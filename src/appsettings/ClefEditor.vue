<template>
	<NcDialog
		:open="open"
		:name="clef ? t('Edit clef') : t('Add clef')"
		@update:open="emit('update:open', $event)">
		<div class="clef-form">
			<ClefPreview :clef="form" />
			<NcTextField
				v-model="form.title"
				:label="t('Title (optional)')"
				maxlength="160" />
			<NcSelect
				:modelValue="
					signOptions.find((option) => option.value === form.sign)
				"
				:options="availableSigns"
				:inputLabel="t('Sign')"
				:clearable="false"
				:searchable="false"
				@update:modelValue="setSign($event?.value)" />
			<NcSelect
				:modelValue="
					lineOptions.find((option) => option.value === form.line)
				"
				:options="lineOptions"
				:inputLabel="t('Line')"
				:disabled="!pitched"
				:clearable="false"
				:searchable="false"
				@update:modelValue="form.line = $event?.value ?? form.line" />
			<NcSelect
				:modelValue="
					octaveOptions.find((option) => option.value === form.octave)
				"
				:options="octaveOptions"
				:inputLabel="t('Octave')"
				:disabled="!pitched"
				:clearable="false"
				:searchable="false"
				@update:modelValue="form.octave = $event?.value ?? form.octave" />
		</div>
		<template #actions>
			<NcButton
				:disabled="saving || confirming"
				@click="emit('update:open', false)">
				{{ t('Cancel') }}
			</NcButton>
			<NcButton
				variant="primary"
				:disabled="saving || confirming"
				@click="save">
				{{ t('Save') }}
			</NcButton>
		</template>
	</NcDialog>
</template>

<script setup lang="ts">
import type {
	Clef,
	ClefApiPostClefPayload,
} from '@/api/generated/openapi/data-contracts'

import { spawnDialog } from '@nextcloud/vue/functions/dialog'
import { computed, reactive, ref, watch } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import ClefPreview from '@/components/ClefPreview.vue'
import ConfirmationDialog from '@/components/ConfirmationDialog.vue'
import { t } from '@/utils/l10n'

const props = withDefaults(
	defineProps<{ open: boolean; clef?: Clef | null; saving?: boolean }>(),
	{ clef: null, saving: false },
)
const emit = defineEmits<{
	'update:open': [value: boolean]
	save: [value: ClefApiPostClefPayload]
}>()
const form = reactive<{
	sign: string
	line: number | null
	octave: number
	title: string
}>({ sign: 'G', line: 2, octave: 0, title: '' })
const confirming = ref(false)
const signOptions = [
	{ value: 'G', label: t('G clef') },
	{ value: 'C', label: t('C clef') },
	{ value: 'F', label: t('F clef') },
	{ value: 'percussion', label: t('Percussion') },
	{ value: 'TAB', label: t('Tablature') },
]
const lineOptions = [1, 2, 3, 4, 5].map((value) => ({ value, label: String(value) }))
const octaveOptions = [-2, -1, 0, 1, 2].map((value) => ({
	value,
	label: String(value),
}))
const pitched = computed(() => ['G', 'C', 'F'].includes(form.sign))
const availableSigns = computed(() =>
	props.clef
		? signOptions.filter(
				(option) =>
					['G', 'C', 'F'].includes(option.value)
					=== ['G', 'C', 'F'].includes(props.clef!.sign),
			)
		: signOptions,
)

watch(
	() => props.open,
	(open) => {
		if (!open) {
			return
		}
		Object.assign(
			form,
			props.clef
				? {
						sign: props.clef.sign,
						line: props.clef.line,
						octave: props.clef.octave,
						title: props.clef.title ?? '',
					}
				: { sign: 'G', line: 2, octave: 0, title: '' },
		)
	},
)

function setSign(sign: string | undefined): void {
	if (!sign || sign === form.sign) {
		return
	}
	form.sign = sign
	form.line = ({ G: 2, C: 3, F: 4 } as Record<string, number>)[sign] ?? null
	if (!pitched.value && !props.clef) {
		form.octave = 0
	}
}

async function save(): Promise<void> {
	if (props.clef) {
		if (confirming.value) {
			return
		}
		confirming.value = true
		try {
			const confirmed = await spawnDialog(ConfirmationDialog, {
				title: t('Edit clef'),
				// prettier-ignore
				message: t('Changes affect every preset and part variant using this clef.'),
				countdown: null,
			})
			if (!confirmed) {
				return
			}
		} finally {
			confirming.value = false
		}
	}
	emit('save', {
		sign: form.sign,
		line: form.line,
		octave: form.octave,
		title: form.title.trim(),
	})
}
</script>

<style scoped>
.clef-form {
	display: flex;
	flex-direction: column;
	gap: 12px;
}
.clef-form > :first-child {
	align-self: center;
}
</style>
