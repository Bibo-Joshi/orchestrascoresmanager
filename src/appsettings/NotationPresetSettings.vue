<template>
	<div class="preset-settings">
		<ContentStateWrapper
			:loading="store.isLoading"
			:error="!store.isLoaded && !store.isLoading"
			:isEmpty="store.notationPresets.length === 0"
			:loadingText="t('Loading notation presets…')"
			:errorText="t('Could not load clefs and notation presets.')"
			:emptyText="t('No notation presets have been created yet.')">
			<ul>
				<NcListItem
					v-for="preset in store.notationPresets"
					:key="preset.id"
					:name="preset.title"
					forceDisplayActions>
					<template #subname>
						{{ preset.description ? `${preset.description} · ` : ''
						}}{{ presetTranspositionLabel(preset) }}
					</template>
					<template #actions>
						<NcActionButton :disabled="saving" @click="edit(preset)">
							<template #icon> <EditIcon :size="20" /> </template
							>{{ t('Edit') }}
						</NcActionButton>
						<NcActionButton :disabled="saving" @click="remove(preset)">
							<template #icon> <DeleteIcon :size="20" /> </template
							>{{ t('Delete') }}
						</NcActionButton>
					</template>
				</NcListItem>
			</ul>
		</ContentStateWrapper>
		<NcButton v-if="!store.isLoaded && !store.isLoading" @click="load">
			{{ t('Retry') }}
		</NcButton>
		<NcButton
			:disabled="store.isLoading || !store.isLoaded || saving"
			@click="edit(null)">
			<template #icon> <AddIcon :size="20" /> </template
			>{{ t('Add notation preset') }}
		</NcButton>

		<NcDialog
			v-model:open="editorOpen"
			:name="selected ? t('Edit notation preset') : t('Add notation preset')">
			<div class="preset-form">
				<NcTextField
					v-model="title"
					:label="t('Title')"
					maxlength="160"
					required />
				<NcTextField
					v-model="description"
					:label="t('Description (optional)')"
					maxlength="160" />
				<NcSelect
					:modelValue="
						clefOptions.find((option) => option.value === selectedClef)
					"
					:options="clefOptions"
					:inputLabel="t('Clef')"
					:clearable="false"
					:searchable="false"
					@update:modelValue="
						selectedClef = $event?.value ?? selectedClef
					" />
				<NcButton @click="clefEditorOpen = true">
					{{ t('Add clef') }}
				</NcButton>
				<TranspositionSelection
					v-model="transposition"
					@change="transpositionChanged = true" />
			</div>
			<template #actions>
				<NcButton :disabled="saving" @click="editorOpen = false">
					{{ t('Cancel') }}
				</NcButton>
				<NcButton
					variant="primary"
					:disabled="saving || !title.trim() || !selectedClef"
					@click="save">
					{{ t('Save') }}
				</NcButton>
			</template>
		</NcDialog>
		<ClefEditor v-model:open="clefEditorOpen" @save="setClefDraft" />
	</div>
</template>

<script setup lang="ts">
import type {
	ClefApiPostClefPayload,
	NotationPreset,
	NotationPresetApiPostNotationPresetPayload,
} from '@/api/generated/openapi/data-contracts'
import type { Transposition } from '@/utils/musicalTerms'

import { showError } from '@nextcloud/dialogs'
import { spawnDialog } from '@nextcloud/vue/functions/dialog'
import { computed, onMounted, ref } from 'vue'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcListItem from '@nextcloud/vue/components/NcListItem'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import ClefEditor from '@/appsettings/ClefEditor.vue'
import ConfirmationDialog from '@/components/ConfirmationDialog.vue'
import ContentStateWrapper from '@/components/ContentStateWrapper.vue'
import TranspositionSelection from '@/components/TranspositionSelection.vue'
import { AddIcon, DeleteIcon, EditIcon } from '@/icons/vue-material'
import {
	ClefRefreshError,
	useClefAndNotationStore,
} from '@/stores/clefAndNotationStore'
import { formatClef } from '@/utils/clefRendering'
import { tryShowError } from '@/utils/errorHandling'
import { t } from '@/utils/l10n'
import { formatTransposition } from '@/utils/musicalTerms'

const store = useClefAndNotationStore()
const saving = ref(false)
const editorOpen = ref(false)
const clefEditorOpen = ref(false)
const selected = ref<NotationPreset | null>(null)
const title = ref('')
const description = ref('')
const selectedClef = ref('')
const clefDraft = ref<ClefApiPostClefPayload | null>(null)
const transposition = ref<Transposition>({ diatonic: 0, chromatic: 0, octave: 0 })
const transpositionChanged = ref(false)

/**
 * Format a preset's transposition label.
 * @param preset - The preset to display
 * @return The translated transposition label
 */
function presetTranspositionLabel(preset: NotationPreset): string {
	const note = formatTransposition(preset.transposition)
	return t('in {note}', { note })
}

const clefOptions = computed(() => [
	...store.clefs.map((clef) => ({
		value: String(clef.id),
		label: clef.title || formatClef(clef),
	})),
	...(clefDraft.value
		? [
				{
					value: 'draft',
					label:
						clefDraft.value.title
						|| formatClef({
							sign: clefDraft.value.sign,
							line: clefDraft.value.line ?? null,
							octave: clefDraft.value.octave ?? 0,
						}),
				},
			]
		: []),
])

async function load(): Promise<void> {
	await tryShowError(
		() => store.initialize(),
		t('Could not load clefs and notation presets.'),
	)
}
onMounted(load)

function edit(preset: NotationPreset | null): void {
	selected.value = preset
	title.value = preset?.title ?? ''
	description.value = preset?.description ?? ''
	clefDraft.value = null
	selectedClef.value = preset
		? String(preset.clefId)
		: String(store.clefs[0]?.id ?? '')
	transposition.value = preset?.transposition ?? {
		diatonic: 0,
		chromatic: 0,
		octave: 0,
	}
	transpositionChanged.value = false
	editorOpen.value = true
}

function setClefDraft(value: ClefApiPostClefPayload): void {
	clefDraft.value = value
	selectedClef.value = 'draft'
	clefEditorOpen.value = false
}

async function save(): Promise<void> {
	if (!selectedClef.value || !title.value.trim()) {
		return
	}
	const clef =
		selectedClef.value === 'draft'
			? clefDraft.value
			: { id: Number(selectedClef.value) }
	if (!clef) {
		return
	}
	saving.value = true
	try {
		if (
			selected.value
			&& (selectedClef.value !== String(selected.value.clefId)
				|| transpositionChanged.value)
		) {
			const confirmed = await spawnDialog(ConfirmationDialog, {
				title: t('Edit notation preset'),
				// prettier-ignore
				message: t('Changing the clef or transposition unlinks mismatching part variants from this preset.'),
				countdown: null,
			})
			if (!confirmed) {
				return
			}
		}
		const payload: NotationPresetApiPostNotationPresetPayload = {
			clef,
			title: title.value.trim(),
			description: description.value.trim(),
			transposition: transposition.value,
		}
		await tryShowError(async () => {
			try {
				if (selected.value) {
					await store.updateNotationPreset(selected.value.id, {
						clef: payload.clef,
						title: payload.title,
						description: payload.description,
						...(transpositionChanged.value
							? { transposition: payload.transposition }
							: {}),
					})
				} else {
					await store.createNotationPreset(payload)
				}
				editorOpen.value = false
			} catch (error) {
				if (!(error instanceof ClefRefreshError)) {
					throw error
				}
				editorOpen.value = false
				showError(
					// prettier-ignore
					t('The preset was saved, but its clef could not be loaded. Please retry loading.'),
				)
			}
		}, t('Could not save notation preset.'))
	} finally {
		saving.value = false
	}
}

async function remove(preset: NotationPreset): Promise<void> {
	saving.value = true
	try {
		const confirmed = await spawnDialog(ConfirmationDialog, {
			title: t('Delete notation preset'),
			// prettier-ignore
			message: t('Delete "{name}"? Part variants will keep their clef and transposition but will be unlinked from this preset.', { name: preset.title }),
			countdown: null,
		})
		if (confirmed) {
			await tryShowError(
				() => store.deleteNotationPreset(preset.id),
				t('Could not delete notation preset.'),
			)
		}
	} finally {
		saving.value = false
	}
}
</script>

<style scoped>
.preset-settings,
.preset-form {
	display: flex;
	flex-direction: column;
	gap: 12px;
}
</style>
