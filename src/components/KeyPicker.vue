<template>
	<div class="key-picker">
		<svg
			ref="wheel"
			class="key-picker__wheel"
			:viewBox="`0 0 ${VIEWBOX_SIZE} ${VIEWBOX_SIZE}`"
			role="group"
			:aria-label="t('Musical key')">
			<g
				v-for="group in geometry"
				:key="group.position">
				<path
					:d="group.majorPath"
					class="key-picker__ring key-picker__ring--major" />

				<path
					:d="group.minorPath"
					class="key-picker__ring key-picker__ring--minor" />

				<template v-if="group.enharmonic">
					<path
						:d="group.majorPath"
						class="key-picker__enharmonic" />

					<path
						:d="group.minorPath"
						class="key-picker__enharmonic" />

					<line
						v-for="(line, index) in getDividerLines(group)"
						:key="index"
						:x1="line.start.x"
						:y1="line.start.y"
						:x2="line.end.x"
						:y2="line.end.y"
						class="key-picker__divider" />
				</template>

				<g
					v-for="segment in group.segments"
					:key="segment.id"
					class="key-picker__segment"
					:class="{
						'key-picker__segment--selected': isSelected(segment.key),
						'key-picker__segment--equivalent': isEquivalent(segment.key),
					}"
					role="button"
					:tabindex="isFocused(segment.key) ? 0 : -1"
					:data-key-id="segment.id"
					:aria-label="formatMusicalKey(segment.key, notation, 'full')"
					:aria-pressed="isSelected(segment.key)"
					@focus="focusedKey = { ...segment.key }"
					@keydown="handleNavigation($event, segment.key)"
					@click="selectKey(segment.key)"
					@keydown.enter.stop.prevent="selectKey(segment.key)"
					@keydown.space.stop.prevent="selectKey(segment.key)">
					<title>{{ formatMusicalKey(segment.key, notation, 'full') }}</title>

					<path
						:d="segment.path"
						class="key-picker__selection" />

					<text
						:x="segment.label.x"
						:y="segment.label.y + 4"
						class="key-picker__label"
						:class="{
							'key-picker__label--major': segment.key.mode === 'major',
							'key-picker__label--minor': segment.key.mode === 'minor',
							'key-picker__label--compact': segment.enharmonic,
						}">
						{{ formatMusicalKey(segment.key, notation, 'picker') }}
					</text>

					<text
						v-if="segment.accidentalLabel"
						:x="segment.accidentalLabel.x"
						:y="segment.accidentalLabel.y + 3"
						class="key-picker__accidentals">
						{{ formatAccidentals(segment.key.fifth) }}
					</text>
				</g>
			</g>

			<circle
				:cx="CENTER"
				:cy="CENTER"
				:r="CENTER_RADIUS"
				class="key-picker__center" />

			<text
				:x="CENTER"
				:y="selectedKey ? CENTER - 7 : CENTER + 5"
				class="key-picker__current">
				{{ selectedKeyLabel }}
			</text>

			<g
				v-if="selectedKey"
				class="key-picker__clear"
				role="button"
				tabindex="0"
				:aria-label="t('Clear musical key')"
				@click="selectKey(null)"
				@keydown.enter.stop.prevent="selectKey(null)"
				@keydown.space.stop.prevent="selectKey(null)">
				<title>{{ t('Clear musical key') }}</title>

				<rect
					:x="CENTER - 21"
					:y="CENTER + 5"
					width="42"
					height="28"
					rx="8" />

				<text
					:x="CENTER"
					:y="CENTER + 25">×</text>
			</g>
		</svg>
	</div>
</template>

<script setup lang="ts">
import type { MusicalKey } from '@/types/musicalKey'
import type { KeyPickerGroup } from '@/utils/keyPickerGeometry'

import { getLanguage } from '@nextcloud/l10n'
import { computed, nextTick, ref, watch } from 'vue'
import {
	CENTER,
	CENTER_RADIUS,
	createKeyPickerGeometry,
	INNER_RADIUS,
	MIDDLE_RADIUS,
	OUTER_RADIUS,
	polarPoint,
	VIEWBOX_SIZE,
} from '@/utils/keyPickerGeometry'
import { navigateMusicalKey } from '@/utils/keyPickerNavigation'
import { t } from '@/utils/l10n'
import {
	formatMusicalKey,
	getCirclePosition,
	getMusicalKeyNotation,
	isMusicalKey,
	musicalKeysEqual,
} from '@/utils/musicalKeyUtils'

const props = defineProps<{
	modelValue: MusicalKey | null
}>()

const emit = defineEmits<{
	'update:modelValue': [value: MusicalKey | null]
	select: [value: MusicalKey | null]
}>()

const geometry = createKeyPickerGeometry()

const wheel = ref<SVGSVGElement | null>(null)

const focusedKey = ref<MusicalKey>(isMusicalKey(props.modelValue)
	? { ...props.modelValue }
	: { fifth: 0, mode: 'major' })

const notation = getMusicalKeyNotation(getLanguage())

const selectedKey = computed(() => {
	return isMusicalKey(props.modelValue)
		? props.modelValue
		: null
})

watch(selectedKey, (key) => {
	focusedKey.value = key
		? { ...key }
		: { fifth: 0, mode: 'major' }
})

/**
 * Check whether a key is the current keyboard focus target.
 *
 * @param key Musical key
 */
function isFocused(key: MusicalKey): boolean {
	return musicalKeysEqual(focusedKey.value, key)
}

/**
 * Move the focus to a key without changing the selection.
 *
 * @param key Musical key
 */
async function focusKey(key: MusicalKey): Promise<void> {
	focusedKey.value = { ...key }

	await nextTick()

	const element = wheel.value?.querySelector<SVGElement>(`[data-key-id="${key.fifth}-${key.mode}"]`)

	element?.focus()
}

/**
 * Focus the current key when the picker is opened.
 */
function focus(): void {
	void focusKey(focusedKey.value)
}

defineExpose({ focus })

/**
 * Handle navigation independently of selection.
 *
 * @param event Keyboard event
 * @param key Currently focused key
 */
function handleNavigation(
	event: KeyboardEvent,
	key: MusicalKey,
): void {
	const next = navigateMusicalKey(key, event.key)

	if (next === null) {
		return
	}

	event.preventDefault()
	event.stopPropagation()

	void focusKey(next)
}

const selectedKeyLabel = computed(() => {
	return selectedKey.value
		? formatMusicalKey(selectedKey.value, notation, 'full')
		: '—'
})

/**
 * Check whether the given key is selected.
 *
 * @param key Musical key
 */
function isSelected(key: MusicalKey): boolean {
	return musicalKeysEqual(selectedKey.value, key)
}

/**
 * Check whether the given key is the enharmonic equivalent
 * of the selected key, preserving the selected mode.
 *
 * @param key Musical key
 */
function isEquivalent(key: MusicalKey): boolean {
	const current = selectedKey.value

	return current !== null
		&& current.mode === key.mode
		&& current.fifth !== key.fifth
		&& getCirclePosition(current) === getCirclePosition(key)
}

/**
 * Select a key or clear the current selection.
 *
 * @param key Musical key or null
 */
function selectKey(key: MusicalKey | null): void {
	const value = key === null ? null : { ...key }

	if (!musicalKeysEqual(selectedKey.value, value)) {
		emit('update:modelValue', value)
	}

	emit('select', value)
}

/**
 * Format the number and type of accidentals.
 *
 * @param fifth Number of fifths
 */
function formatAccidentals(fifth: number): string {
	if (fifth === 0) {
		return '0'
	}

	return `${Math.abs(fifth)}${fifth > 0 ? '♯' : '♭'}`
}

/**
 * Calculate the subtle divider between enharmonic alternatives.
 *
 * @param group Circle position
 */
function getDividerLines(group: KeyPickerGroup) {
	const angle = group.position * Math.PI / 6

	return [
		{
			start: polarPoint(INNER_RADIUS, angle),
			end: polarPoint(MIDDLE_RADIUS, angle),
		},
		{
			start: polarPoint(MIDDLE_RADIUS, angle),
			end: polarPoint(OUTER_RADIUS, angle),
		},
	]
}
</script>

<style scoped lang="scss">
.key-picker {
	width: 300px;
	max-width: 100%;
	user-select: none;
	color: var(--color-main-text);

	&__wheel {
		display: block;
		width: 100%;
		height: auto;
	}

	&__ring {
		stroke: var(--color-border-dark);
		stroke-width: 0.8;

		&--major {
			fill: var(--color-main-background);
		}

		&--minor {
			fill: var(--color-background-hover);
		}
	}

	&__enharmonic {
		fill: var(--color-primary-element);
		opacity: 0.15;
		pointer-events: none;
	}

	&__divider {
		stroke: var(--color-border-dark);
		stroke-width: 0.65;
		opacity: 0.45;
		pointer-events: none;
	}

	&__segment {
		cursor: pointer;
		outline: none;

		&--selected {
			.key-picker__selection {
				fill: var(--color-primary-element);
			}

			.key-picker__label,
			.key-picker__accidentals {
				fill: var(--color-primary-element-text);
			}
		}

		&--equivalent .key-picker__selection {
			fill: var(--color-primary-element);
			fill-opacity: 0.14;
			stroke: var(--color-primary-element);
			stroke-dasharray: 2 2;
		}

		&:hover .key-picker__selection {
			stroke: var(--color-primary-element);
			stroke-width: 1.5;
		}

		&:focus-visible .key-picker__selection {
			stroke: var(--color-main-text);
			stroke-width: 2.5;
			stroke-dasharray: 4 2;
		}
	}

	&__selection {
		fill: transparent;
		pointer-events: all;
	}

	&__label,
	&__accidentals,
	&__current,
	&__clear text {
		fill: currentcolor;
		text-anchor: middle;
		pointer-events: none;
	}

	&__label {
		&--major {
			font-size: 19px;
			font-weight: 650;
		}

		&--minor {
			font-size: 16px;
			font-weight: 500;
		}

		&--compact {
			font-size: 11px;

			&.key-picker__label--major {
				font-size: 13px;
			}
		}
	}

	&__accidentals {
		font-size: 10px;
		opacity: 0.75;
	}

	&__center {
		fill: var(--color-main-background);
		stroke: var(--color-border-dark);
		stroke-width: 0.8;
	}

	&__current {
		font-size: 15px;
		font-weight: 650;
	}

	&__clear {
		cursor: pointer;
		outline: none;

		rect {
			fill: var(--color-background-hover);
		}

		text {
			font-size: 21px;
		}

		&:hover rect,
		&:focus-visible rect {
			stroke: var(--color-primary-element);
		}
	}
}
</style>
