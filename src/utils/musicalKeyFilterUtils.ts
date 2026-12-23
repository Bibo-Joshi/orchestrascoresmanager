import type { MusicalKey } from '@/types/musicalKey'

import {
	getCirclePosition,
	isMusicalKey,
	musicalKeysEqual,
} from './musicalKeyUtils.ts'

export type MusicalKeyFilterModel
	= | {
		filterType: 'musicalKey'
		type: 'key'
		key: MusicalKey
		includeEnharmonic: boolean
	}
	| {
		filterType: 'musicalKey'
		type: 'empty' | 'notEmpty'
	}

/**
 * Check whether a value matches the musical key filter.
 *
 * Enharmonic matching preserves the distinction between major and minor.
 * Missing and invalid values are treated as empty.
 *
 * @param value The score's musical key
 * @param model The active filter model, or null for an inactive filter
 * @return Whether the value matches the filter
 */
export function matchesMusicalKeyFilter(
	value: unknown,
	model: MusicalKeyFilterModel | null,
): boolean {
	if (model === null) {
		return true
	}

	if (model.type !== 'key') {
		return model.type === 'empty'
			? !isMusicalKey(value)
			: isMusicalKey(value)
	}

	if (!isMusicalKey(value) || !isMusicalKey(model.key)) {
		return false
	}

	if (!model.includeEnharmonic) {
		return musicalKeysEqual(value, model.key)
	}

	return value.mode === model.key.mode
		&& getCirclePosition(value) === getCirclePosition(model.key)
}
