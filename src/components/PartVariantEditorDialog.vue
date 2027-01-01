<template>
	<NcDialog
		v-model:open="open"
		:name="variant ? t('Edit part variant') : t('Add part variant')">
		<div class="variant-editor">
			<NcSelect
				:modelValue="
					presetOptions.find(
						(option) => option.value === draft.notationPresetId,
					) ?? null
				"
				:options="presetOptions"
				:inputLabel="t('Notation preset (optional)')"
				:clearable="true"
				:searchable="false"
				@update:modelValue="setPreset($event?.value ?? null)" />
			<div class="clef-selection">
				<NcSelect
					class="clef-select"
					:modelValue="
						clefOptions.find((option) => option.value === selectedClef)
						?? null
					"
					:options="clefOptions"
					:inputLabel="t('Clef')"
					:clearable="false"
					:searchable="false"
					@update:modelValue="setClef($event?.value ?? '')" />
				<NcButton @click="clefEditorOpen = true">
					{{ t('Add clef') }}
				</NcButton>
			</div>
			<ClefPreview
				v-if="previewClef"
				class="clef-preview"
				:clef="previewClef" />
			<NcButton @click="openTransposition">
				{{ transpositionLabel }}
			</NcButton>
			<NcTextField
				v-model="draft.description"
				:label="t('Variant description (optional)')"
				maxlength="160" />
		</div>
		<template #actions>
			<NcButton @click="open = false">
				{{ t('Cancel') }}
			</NcButton>
			<NcButton variant="primary" :disabled="!hasNotation" @click="save">
				{{ t('Done') }}
			</NcButton>
		</template>
	</NcDialog>
	<NcDialog v-model:open="transpositionOpen" :name="t('Select transposition')">
		<TranspositionSelection v-model="transpositionDraft" />
		<template #actions>
			<NcButton @click="transpositionOpen = false">
				{{ t('Cancel') }}
			</NcButton>
			<NcButton variant="primary" @click="saveTransposition">
				{{ t('Save') }}
			</NcButton>
		</template>
	</NcDialog>
	<ClefEditor v-model:open="clefEditorOpen" @save="setClefDraft" />
</template>

<script setup lang="ts">
import type {
	Clef,
	ClefApiPostClefPayload,
	PartVariant,
} from '@/api/generated/openapi/data-contracts'
import type { VariantDraft } from '@/types/parts'
import type { Transposition } from '@/utils/musicalTerms'

import { computed, ref, watch } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import ClefEditor from '@/appsettings/ClefEditor.vue'
import ClefPreview from '@/components/ClefPreview.vue'
import TranspositionSelection from '@/components/TranspositionSelection.vue'
import { useClefAndNotationStore } from '@/stores/clefAndNotationStore'
import { formatClef } from '@/utils/clefRendering'
import { t } from '@/utils/l10n'
import { formatTransposition } from '@/utils/musicalTerms'

const props = defineProps<{
	open: boolean
	draft: VariantDraft
	variant?: PartVariant | null
}>()
const emit = defineEmits<{
	'update:open': [value: boolean]
	save: [value: VariantDraft]
}>()

const store = useClefAndNotationStore()
const open = computed({
	get: () => props.open,
	set: (value: boolean) => emit('update:open', value),
})
const draft = ref<VariantDraft>({
	...props.draft,
	transposition: { ...props.draft.transposition },
})
const transpositionLabel = computed(() => {
	const note = formatTransposition(draft.value.transposition)
	return t('Edit transposition: {note}', { note })
})
const selectedClef = ref(
	props.draft.newClef
		? 'draft'
		: props.draft.clefId === null
			? ''
			: String(props.draft.clefId),
)
const clefEditorOpen = ref(false)
const transpositionOpen = ref(false)
const transpositionDraft = ref<Transposition>({ ...props.draft.transposition })
const hasNotation = computed(
	() =>
		draft.value.notationPresetId !== null
		|| draft.value.clefId !== null
		|| draft.value.newClef !== null,
)
const presetOptions = computed(() =>
	store.notationPresets.map((preset) => ({
		value: preset.id,
		label: preset.title,
	})),
)
const clefOptions = computed(() => [
	...store.clefs.map((clef) => ({
		value: String(clef.id),
		label: clef.title || formatClef(clef),
	})),
	...(draft.value.newClef
		? [
				{
					value: 'draft',
					label:
						draft.value.newClef.title
						|| formatClef({
							sign: draft.value.newClef.sign,
							line: draft.value.newClef.line ?? null,
							octave: draft.value.newClef.octave ?? 0,
						}),
				},
			]
		: []),
])
const previewClef = computed<Pick<Clef, 'sign' | 'line' | 'octave'> | null>(() => {
	if (draft.value.newClef) {
		return {
			sign: draft.value.newClef.sign,
			line: draft.value.newClef.line ?? null,
			octave: draft.value.newClef.octave ?? 0,
		}
	}
	return store.clefs.find((clef) => clef.id === draft.value.clefId) ?? null
})

watch(
	() => [props.open, props.draft] as const,
	([isOpen, value]) => {
		if (isOpen) {
			draft.value = { ...value, transposition: { ...value.transposition } }
			selectedClef.value = value.newClef
				? 'draft'
				: value.clefId === null
					? ''
					: String(value.clefId)
		}
	},
	{ deep: true },
)

function setPreset(id: number | null): void {
	draft.value.notationPresetId = id
	if (id === null) {
		return
	}
	const preset = store.notationPresets.find((item) => item.id === id)
	if (preset) {
		draft.value.clefId = preset.clefId
		draft.value.newClef = null
		selectedClef.value = String(preset.clefId)
		draft.value.transposition = { ...preset.transposition }
	}
}

function setClef(value: string): void {
	selectedClef.value = value
	draft.value.notationPresetId = null
	draft.value.newClef = null
	draft.value.clefId = value ? Number(value) : null
}

function setClefDraft(value: ClefApiPostClefPayload): void {
	draft.value.notationPresetId = null
	draft.value.newClef = value
	draft.value.clefId = null
	selectedClef.value = 'draft'
	clefEditorOpen.value = false
}

function openTransposition(): void {
	transpositionDraft.value = { ...draft.value.transposition }
	transpositionOpen.value = true
}

function saveTransposition(): void {
	draft.value.notationPresetId = null
	draft.value.transposition = { ...transpositionDraft.value }
	transpositionOpen.value = false
}

function save(): void {
	if (!hasNotation.value) {
		return
	}
	emit('save', { ...draft.value, transposition: { ...draft.value.transposition } })
	open.value = false
}
</script>

<style scoped>
.variant-editor {
	display: flex;
	flex-direction: column;
	gap: 12px;
}
.clef-selection {
	display: flex;
	flex-wrap: wrap;
	align-items: flex-end;
	gap: 8px;
}
.clef-select {
	width: 100%;
}
.clef-preview {
	align-self: center;
}
</style>
