<template>
	<NcDialog
		v-model:open="open"
		:name="score ? t('Edit conductor’s score') : t('Add conductor’s score')">
		<div class="conductor-editor">
			<NcSelect
				:modelValue="
					typeOptions.find((option) => option.value === type) ?? null
				"
				:options="typeOptions"
				:inputLabel="t('Score type')"
				:clearable="false"
				:searchable="false"
				:disabled="hasBothTypes"
				@update:modelValue="type = $event?.value ?? type" />
			<NcTextField
				v-model="description"
				:label="t('Description (optional)')"
				maxlength="160" />
		</div>
		<template #actions>
			<NcButton :disabled="saving" @click="open = false">
				{{ t('Cancel') }}
			</NcButton>
			<NcButton variant="primary" :disabled="saving || !type" @click="save">
				{{ t('Save') }}
			</NcButton>
		</template>
	</NcDialog>
</template>

<script setup lang="ts">
import type { ConductorsScore } from '@/api/generated/openapi/data-contracts'

import { computed, ref, watch } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import { useConductorsScoresStore } from '@/stores/conductorsScoresStore'
import { tryShowError } from '@/utils/errorHandling'
import { t } from '@/utils/l10n'

const props = defineProps<{
	open: boolean
	scoreId: number
	score: ConductorsScore | null
	available: ConductorsScore[]
}>()
const emit = defineEmits<{ 'update:open': [value: boolean]; saved: [] }>()
const open = computed({
	get: () => props.open,
	set: (value: boolean) => emit('update:open', value),
})
const store = useConductorsScoresStore()
const type = ref<'full' | 'condensed' | ''>('')
const description = ref('')
const saving = ref(false)
const hasBothTypes = computed(
	() =>
		props.available.some((entry) => entry.type === 'full')
		&& props.available.some((entry) => entry.type === 'condensed'),
)
const typeOptions = computed(() => {
	const current = props.score?.type
	return (['full', 'condensed'] as const)
		.filter(
			(value) =>
				value === current
				|| !props.available.some((entry) => entry.type === value),
		)
		.map((value) => ({
			value,
			label: value === 'full' ? t('Full score') : t('Condensed score'),
		}))
})

watch(
	() => [props.open, props.score] as const,
	([isOpen, score]) => {
		if (isOpen) {
			type.value = score?.type ?? typeOptions.value[0]?.value ?? ''
			description.value = score?.description ?? ''
		}
	},
)

async function save(): Promise<void> {
	const selectedType = type.value
	if (saving.value || (selectedType !== 'full' && selectedType !== 'condensed')) {
		return
	}
	saving.value = true
	try {
		await tryShowError(async () => {
			if (props.score) {
				await store.updateScore(props.score.id, {
					type: selectedType,
					description: description.value,
				})
			} else {
				await store.createScore(props.scoreId, {
					type: selectedType,
					description: description.value,
				})
			}
			open.value = false
			emit('saved')
		}, t('Could not save conductor’s score.'))
	} finally {
		saving.value = false
	}
}
</script>

<style scoped>
.conductor-editor {
	display: flex;
	flex-direction: column;
	gap: 12px;
}
</style>
