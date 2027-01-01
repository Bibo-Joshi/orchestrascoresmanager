<template>
	<div class="transposition-selection">
		<NcNoteCard v-if="unsupported && !changed" type="warning">
			{{ unsupportedTranspositionNotice }}
			{{ formatTransposition(modelValue, 'verbose') }}
		</NcNoteCard>
		<PianoKeyboard :modelValue="pitch" @update:modelValue="setPitch" />
		<div class="radio-groups">
			<NcRadioGroup
				:modelValue="spellingKey"
				:label="t('Note spelling')"
				@update:modelValue="setSpelling">
				<NcRadioGroupButton
					v-for="option in currentSpellings"
					:key="keyOf(option)"
					:value="keyOf(option)"
					:label="option.label" />
			</NcRadioGroup>
			<NcRadioGroup
				:modelValue="String(octave)"
				:label="t('Octave')"
				@update:modelValue="setOctave">
				<NcRadioGroupButton
					v-for="value in [-2, -1, 0, 1, 2]"
					:key="value"
					:value="String(value)"
					:label="String(value)" />
			</NcRadioGroup>
		</div>
		<NcNoteCard type="info">
			{{ writtenCDescription }}
		</NcNoteCard>
	</div>
</template>

<script setup lang="ts">
import type { Spelling, Transposition } from '@/utils/musicalTerms'

import { computed, ref, watch } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcRadioGroup from '@nextcloud/vue/components/NcRadioGroup'
import NcRadioGroupButton from '@nextcloud/vue/components/NcRadioGroupButton'
import PianoKeyboard from '@/components/PianoKeyboard.vue'
import { t } from '@/utils/l10n'
import {
	findSpelling,
	formatTransposition,
	pitchClass,
	spellings,
} from '@/utils/musicalTerms'

const props = defineProps<{ modelValue: Transposition }>()
const emit = defineEmits<{
	'update:modelValue': [value: Transposition]
	change: []
}>()

const unsupportedTranspositionNotice = computed(() =>
	// prettier-ignore
	t('This transposition cannot be edited with the keyboard. Its exact values will be preserved unless you select a replacement.'),
)
const pitch = ref(0)
const spellingKey = ref('0:0')
const octave = ref(0)
const unsupported = ref(false)
const changed = ref(false)

const currentSpellings = computed(() =>
	spellings().filter((item) => pitchClass(item.chromatic) === pitch.value),
)
const currentSpelling = computed(
	() =>
		currentSpellings.value.find((item) => keyOf(item) === spellingKey.value)
		?? currentSpellings.value[0]!,
)
const currentTransposition = computed<Transposition>(() => ({
	diatonic: currentSpelling.value.diatonic,
	chromatic: currentSpelling.value.chromatic,
	octave: octave.value,
}))
const displayTransposition = computed(() =>
	unsupported.value && !changed.value
		? props.modelValue
		: currentTransposition.value,
)
const writtenCDescription = computed(() => {
	const note = formatTransposition(displayTransposition.value, 'verbose')
	return t('A written C sounds as {note}.', { note })
})

function keyOf(item: Spelling): string {
	return `${item.diatonic}:${item.chromatic}`
}

function setValue(value: Transposition): void {
	changed.value = true
	emit('update:modelValue', value)
	emit('change')
}

function setPitch(value: number): void {
	pitch.value = value
	const choices = spellings().filter(
		(item) => pitchClass(item.chromatic) === value,
	)
	const naturalIntervals: Record<number, number> = {
		0: 0,
		1: 2,
		2: 4,
		3: 5,
		'-3': -5,
		'-2': -3,
		'-1': -1,
	}
	const natural = choices.find(
		(item) => naturalIntervals[item.diatonic] === item.chromatic,
	)
	spellingKey.value = keyOf(natural ?? choices[0]!)
	setValue(currentTransposition.value)
}

function setSpelling(value: string): void {
	spellingKey.value = value
	setValue(currentTransposition.value)
}

function setOctave(value: string): void {
	octave.value = Number(value)
	setValue(currentTransposition.value)
}

watch(
	() => props.modelValue,
	(value) => {
		const spelling = findSpelling(value)
		unsupported.value = !spelling || Math.abs(value.octave) > 2
		pitch.value = spelling ? pitchClass(spelling.chromatic) : 0
		spellingKey.value = spelling ? keyOf(spelling) : '0:0'
		octave.value = unsupported.value ? 0 : value.octave
		changed.value = false
	},
	{ immediate: true, deep: true },
)
</script>

<style scoped>
.transposition-selection {
	display: flex;
	flex-direction: column;
	gap: 12px;
}
.radio-groups {
	display: flex;
	flex-wrap: wrap;
	justify-content: center;
	gap: 16px;
}
</style>
