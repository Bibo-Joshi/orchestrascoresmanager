<template>
	<NcDialog v-model:open="open" :name="part ? t('Edit part') : t('Add part')">
		<div class="part-editor">
			<NcTextField
				v-model="title"
				:label="t('Part title')"
				maxlength="160"
				required />
			<NcTextField
				v-model="description"
				:label="t('Part description (optional)')"
				maxlength="160" />
			<template v-if="!part">
				<h3>{{ t('Variants') }}</h3>
				<ul class="draft-list">
					<NcListItem
						v-for="(draft, index) in drafts"
						:key="draft.key"
						:name="variantLabel(draft)"
						forceDisplayActions
						@click.stop.prevent>
						<template #subname>
							{{
								draft.description
								|| (draft.notationPresetId
								|| draft.clefId
								|| draft.newClef
									? ''
									: t('Choose notation'))
							}}
						</template>
						<template #actions>
							<NcActionButton @click="editDraft(index)">
								<template #icon> <EditIcon :size="20" /> </template
								>{{ t('Edit variant') }}
							</NcActionButton>
							<NcActionButton @click="removeDraft(index)">
								<template #icon> <DeleteIcon :size="20" /> </template
								>{{ t('Remove variant') }}
							</NcActionButton>
						</template>
					</NcListItem>
				</ul>
				<NcButton @click="addDraft">
					<template #icon> <AddIcon :size="20" /> </template
					>{{ t('Add variant') }}
				</NcButton>
			</template>
		</div>
		<template #actions>
			<NcButton :disabled="saving" @click="open = false">
				{{ t('Cancel') }}
			</NcButton>
			<NcButton
				variant="primary"
				:disabled="saving || !title.trim() || !draftsValid"
				@click="save">
				{{ t('Save') }}
			</NcButton>
		</template>
	</NcDialog>
	<PartVariantEditorDialog
		v-if="activeDraft"
		v-model:open="variantEditorOpen"
		:draft="activeDraft"
		@save="saveDraft" />
</template>

<script setup lang="ts">
import type {
	Part,
	ScoreApiPostScorePartWithVariantsPayload,
} from '@/api/generated/openapi/data-contracts'
import type { VariantDraft } from '@/types/parts'

import { showError } from '@nextcloud/dialogs'
import { computed, ref, watch } from 'vue'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcListItem from '@nextcloud/vue/components/NcListItem'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import PartVariantEditorDialog from '@/components/PartVariantEditorDialog.vue'
import { AddIcon, DeleteIcon, EditIcon } from '@/icons/vue-material'
import { useClefAndNotationStore } from '@/stores/clefAndNotationStore'
import {
	PartRefreshError,
	usePartsAndVariantsStore,
} from '@/stores/partsAndVariantsStore'
import { createVariantDraft } from '@/types/parts'
import { formatClef } from '@/utils/clefRendering'
import { tryShowError } from '@/utils/errorHandling'
import { t } from '@/utils/l10n'
import { formatTransposition } from '@/utils/musicalTerms'

const props = defineProps<{ open: boolean; scoreId: number; part?: Part | null }>()
const emit = defineEmits<{ 'update:open': [value: boolean]; saved: [] }>()
const open = computed({
	get: () => props.open,
	set: (value: boolean) => emit('update:open', value),
})
const partStore = usePartsAndVariantsStore()
const clefStore = useClefAndNotationStore()
const title = ref('')
const description = ref('')
const drafts = ref<VariantDraft[]>([])
const saving = ref(false)
const variantEditorOpen = ref(false)
const activeDraftIndex = ref<number | null>(null)
const activeDraft = computed(() =>
	activeDraftIndex.value === null
		? null
		: (drafts.value[activeDraftIndex.value] ?? null),
)
const draftsValid = computed(() =>
	drafts.value.every(
		(draft) =>
			draft.notationPresetId !== null
			|| draft.clefId !== null
			|| draft.newClef !== null,
	),
)

watch(
	() => [props.open, props.part] as const,
	([isOpen, part]) => {
		if (!isOpen) {
			return
		}
		title.value = part?.title ?? ''
		description.value = part?.description ?? ''
		drafts.value = part ? [] : [createVariantDraft()]
		activeDraftIndex.value = null
	},
	{ immediate: true },
)

function variantLabel(draft: VariantDraft): string {
	if (draft.notationPresetId !== null) {
		return (
			clefStore.notationPresets.find(
				(preset) => preset.id === draft.notationPresetId,
			)?.title ?? t('Notation preset')
		)
	}
	const clef =
		draft.newClef ?? clefStore.clefs.find((item) => item.id === draft.clefId)
	if (!clef) {
		return t('New variant')
	}
	const clefLabel =
		clef.title
		|| formatClef({
			sign: clef.sign,
			line: clef.line ?? null,
			octave: clef.octave ?? 0,
		})
	const note = formatTransposition(draft.transposition)
	return t('in {clef}, {note}', { clef: clefLabel, note })
}

function addDraft(): void {
	drafts.value.push(createVariantDraft())
	editDraft(drafts.value.length - 1)
}

function editDraft(index: number): void {
	activeDraftIndex.value = index
	variantEditorOpen.value = true
}

function saveDraft(updated: VariantDraft): void {
	if (activeDraftIndex.value === null) {
		drafts.value.push(updated)
	} else {
		drafts.value[activeDraftIndex.value] = updated
	}
}

function removeDraft(index: number): void {
	drafts.value.splice(index, 1)
}

function toPayload(
	draft: VariantDraft,
): ScoreApiPostScorePartWithVariantsPayload['variants'][number] {
	const descriptionValue = draft.description.trim() || null
	if (draft.notationPresetId !== null) {
		return {
			notationPresetId: draft.notationPresetId,
			description: descriptionValue,
		}
	}
	return {
		clef: draft.newClef ?? { id: draft.clefId! },
		transposition: draft.transposition,
		description: descriptionValue,
	}
}

async function save(): Promise<void> {
	if (saving.value || !title.value.trim() || !draftsValid.value) {
		return
	}
	saving.value = true
	try {
		await tryShowError(async () => {
			try {
				if (props.part) {
					await partStore.updatePart(props.part.id, {
						title: title.value.trim(),
						description: description.value.trim(),
					})
				} else {
					await partStore.createPartWithVariants(props.scoreId, {
						title: title.value.trim(),
						description: description.value.trim() || null,
						variants: drafts.value.map(toPayload),
					})
				}
				open.value = false
				emit('saved')
			} catch (error) {
				if (!(error instanceof PartRefreshError)) {
					throw error
				}
				open.value = false
				emit('saved')
				showError(
					// prettier-ignore
					t('The part was saved, but its clef could not be loaded. Refresh the Parts tab before retrying.'),
				)
			}
		}, t('Could not save part.'))
	} finally {
		saving.value = false
	}
}
</script>

<style scoped>
.part-editor {
	display: flex;
	flex-direction: column;
	gap: 12px;
	padding-bottom: 8px;
}
.part-editor h3 {
	margin: 0;
}
.draft-list {
	padding: 0;
	margin: 0;
}
</style>
