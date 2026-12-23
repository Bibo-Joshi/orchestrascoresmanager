<template>
	<div class="key-column-filter">
		<label class="key-column-filter__field">
			<span>{{ t('Filter') }}</span>
			<select v-model="filterType" @change="onFilterTypeChanged">
				<option value="all">{{ t('All keys') }}</option>
				<option value="key">{{ t('Select musical key') }}</option>
				<option value="empty">{{ t('Empty') }}</option>
				<option value="notEmpty">{{ t('Not empty') }}</option>
			</select>
		</label>

		<template v-if="filterType === 'key'">
			<label class="key-column-filter__field">
				<span>{{ t('Musical key') }}</span>
				<select v-model="selectedKeyId" @change="notifyFilterChanged">
					<option
						v-for="key in orderedKeys"
						:key="getKeyId(key)"
						:value="getKeyId(key)">
						{{ formatMusicalKey(key, notation, 'full') }}
					</option>
				</select>
			</label>

			<label class="key-column-filter__checkbox">
				<input
					v-model="includeEnharmonic"
					type="checkbox"
					@change="notifyFilterChanged">
				<span>{{ t('Include enharmonically equivalent keys') }}</span>
			</label>
		</template>

		<button
			type="button"
			class="key-column-filter__reset"
			@click="resetFilter">
			{{ t('Reset') }}
		</button>
	</div>
</template>

<script setup lang="ts">
import type { IDoesFilterPassParams, IFilterParams } from 'ag-grid-community'
import type { MusicalKey } from '@/types/musicalKey'
import type { MusicalKeyFilterModel } from '@/utils/musicalKeyFilterUtils'

import { getLanguage } from '@nextcloud/l10n'
import { ref } from 'vue'
import { t } from '@/utils/l10n'
import { matchesMusicalKeyFilter } from '@/utils/musicalKeyFilterUtils'
import {
	compareMusicalKeys,
	formatMusicalKey,
	getMusicalKeyNotation,
	isMusicalKey,
	MUSICAL_KEYS,
} from '@/utils/musicalKeyUtils'

const props = defineProps<{
	params: IFilterParams<unknown>
}>()

const notation = getMusicalKeyNotation(getLanguage())
const orderedKeys = [...MUSICAL_KEYS].sort(compareMusicalKeys)

type FilterType = 'all' | 'key' | 'empty' | 'notEmpty'

const filterType = ref<FilterType>('all')
const selectedKeyId = ref('0-major')
const includeEnharmonic = ref(false)

/**
 * Return a stable identifier preserving the musical key spelling.
 *
 * @param key The musical key
 */
function getKeyId(key: MusicalKey): string {
	return `${key.fifth}-${key.mode}`
}

/**
 * Return the current filter model, or null when inactive.
 */
function getModel(): MusicalKeyFilterModel | null {
	if (filterType.value === 'all') {
		return null
	}

	if (filterType.value === 'empty' || filterType.value === 'notEmpty') {
		return {
			filterType: 'musicalKey',
			type: filterType.value,
		}
	}

	const key = orderedKeys.find((key) => getKeyId(key) === selectedKeyId.value)

	if (!key) {
		return null
	}

	return {
		filterType: 'musicalKey',
		type: 'key',
		key: { ...key },
		includeEnharmonic: includeEnharmonic.value,
	}
}

/**
 * Restore the supplied filter model without emitting a filter change.
 *
 * @param model The model to restore
 */
function setModel(model: MusicalKeyFilterModel | null): void {
	filterType.value = 'all'
	selectedKeyId.value = '0-major'
	includeEnharmonic.value = false

	if (model?.type === 'key' && isMusicalKey(model.key)) {
		filterType.value = 'key'
		selectedKeyId.value = getKeyId(model.key)
		includeEnharmonic.value = model.includeEnharmonic === true
	} else if (model?.type === 'empty' || model?.type === 'notEmpty') {
		filterType.value = model.type
	}
}

/**
 * Return whether this filter is active.
 */
function isFilterActive(): boolean {
	return getModel() !== null
}

/**
 * Check whether the given row matches the current filter model.
 *
 * @param params The row to check
 */
function doesFilterPass(params: IDoesFilterPassParams<unknown>): boolean {
	return matchesMusicalKeyFilter(
		props.params.getValue<unknown>(params.node),
		getModel(),
	)
}

/**
 * Notify AG Grid about a user-initiated filter change.
 */
function notifyFilterChanged(): void {
	props.params.filterChangedCallback()
}

/**
 * Apply the newly selected filter type.
 */
function onFilterTypeChanged(): void {
	if (filterType.value !== 'key') {
		includeEnharmonic.value = false
	}

	notifyFilterChanged()
}

/**
 * Clear the filter and notify AG Grid.
 */
function resetFilter(): void {
	setModel(null)
	notifyFilterChanged()
}

defineExpose({
	isFilterActive,
	getModel,
	setModel,
	doesFilterPass,
})
</script>

<style scoped lang="scss">
.key-column-filter {
	display: flex;
	flex-direction: column;
	gap: 12px;
	width: 260px;
	max-width: calc(100vw - 32px);
	box-sizing: border-box;
	padding: 12px;
	background: var(--color-main-background);
	color: var(--color-main-text);

	&__field {
		display: flex;
		flex-direction: column;
		gap: 4px;

		select {
			width: 100%;
			min-width: 0;
		}
	}

	&__checkbox {
		display: flex;
		align-items: center;
		gap: 8px;
	}

	&__reset {
		align-self: flex-end;
	}
}
</style>
