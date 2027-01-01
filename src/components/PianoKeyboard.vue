<template>
	<div class="keyboard" role="group" :aria-label="t('Sounding pitch')">
		<svg viewBox="-1 -1 253 102" role="presentation">
			<g v-for="(key, index) in whiteKeys" :key="key">
				<path
					:d="keyPath(index * 36, 36, 100, 3)"
					:class="{ selected: modelValue === key }"
					class="white-key"
					tabindex="0"
					role="button"
					:aria-label="label(key)"
					:aria-pressed="modelValue === key"
					@click="emit('update:modelValue', key)"
					@keydown.enter.prevent="emit('update:modelValue', key)"
					@keydown.space.prevent="emit('update:modelValue', key)" />
			</g>
			<g v-for="key in blackKeys" :key="key.pitch">
				<path
					:d="keyPath(key.x, 21.6, 62, 2)"
					:class="{ selected: modelValue === key.pitch }"
					class="black-key"
					tabindex="0"
					role="button"
					:aria-label="label(key.pitch)"
					:aria-pressed="modelValue === key.pitch"
					@click="emit('update:modelValue', key.pitch)"
					@keydown.enter.prevent="emit('update:modelValue', key.pitch)"
					@keydown.space.prevent="emit('update:modelValue', key.pitch)" />
			</g>
		</svg>
	</div>
</template>

<script setup lang="ts">
import { t } from '@/utils/l10n'
import { pitchClass, spellings } from '@/utils/musicalTerms'

defineProps<{ modelValue: number }>()
const emit = defineEmits<{ 'update:modelValue': [value: number] }>()
const whiteKeys = [0, 2, 4, 5, 7, 9, 11]
const blackKeys = [
	{ pitch: 1, x: 25.2 },
	{ pitch: 3, x: 61.2 },
	{ pitch: 6, x: 133.2 },
	{ pitch: 8, x: 169.2 },
	{ pitch: 10, x: 205.2 },
]

function label(pitch: number): string {
	return spellings()
		.filter((item) => pitchClass(item.chromatic) === pitch)
		.map((item) => item.label)
		.join(' / ')
}

function keyPath(x: number, width: number, height: number, radius: number): string {
	const bottom = height - radius
	return `M${x} 0 H${x + width} V${bottom} Q${x + width} ${height} ${x + width - radius} ${height} H${x + radius} Q${x} ${height} ${x} ${bottom} Z`
}
</script>

<style scoped>
.keyboard {
	width: min(100%, 315px);
	margin-inline: auto;
}
svg {
	width: 100%;
}
path {
	cursor: pointer;
	stroke: var(--color-main-text);
	stroke-width: 1;
}
.white-key {
	fill: var(--color-main-background);
}
.black-key {
	fill: var(--color-main-text);
}
.selected {
	fill: var(--color-primary-element);
}
path:focus {
	outline: none;
}
</style>
