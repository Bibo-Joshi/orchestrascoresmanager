<template>
	<div class="keyboard" role="group" :aria-label="t('Sounding pitch')">
		<svg viewBox="0 0 280 100" role="presentation">
			<g v-for="(key, index) in whiteKeys" :key="key">
				<rect :x="index * 40"
					y="0"
					width="40"
					height="100"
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
				<rect :x="key.x"
					y="0"
					width="24"
					height="62"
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
const blackKeys = [{ pitch: 1, x: 28 }, { pitch: 3, x: 68 }, { pitch: 6, x: 148 }, { pitch: 8, x: 188 }, { pitch: 10, x: 228 }]

function label(pitch: number): string {
	return spellings().filter((item) => pitchClass(item.chromatic) === pitch).map((item) => item.label).join(' / ')
}
</script>

<style scoped>
.keyboard { width: min(100%, 350px); margin-inline: auto; }
svg { width: 100%; }
rect { cursor: pointer; stroke: var(--color-main-text); stroke-width: 1; }
.white-key { fill: var(--color-main-background); }
.black-key { fill: var(--color-main-text); }
.selected { fill: var(--color-primary-element); }
rect:focus-visible { stroke: var(--color-primary-element); stroke-width: 4; }
</style>
