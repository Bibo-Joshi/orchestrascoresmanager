import type { NotationPreset } from '@/api/generated/openapi/data-contracts'

import { n, t } from '@/utils/l10n'

export type Transposition = NotationPreset['transposition']

export interface Spelling {
	label: string
	diatonic: number
	chromatic: number
}

/**
 * Return the supported spellings of a transposed written C.
 */
export function spellings(): Spelling[] {
	return [
		{ label: t('C♭'), diatonic: 0, chromatic: -1 },
		{ label: 'C', diatonic: 0, chromatic: 0 },
		{ label: t('C♯'), diatonic: 0, chromatic: 1 },
		{ label: t('D♭'), diatonic: 1, chromatic: 1 },
		{ label: 'D', diatonic: 1, chromatic: 2 },
		{ label: t('D♯'), diatonic: 1, chromatic: 3 },
		{ label: t('E♭'), diatonic: 2, chromatic: 3 },
		{ label: 'E', diatonic: 2, chromatic: 4 },
		{ label: t('E♯'), diatonic: 2, chromatic: 5 },
		{ label: t('F♭'), diatonic: 3, chromatic: 4 },
		{ label: 'F', diatonic: 3, chromatic: 5 },
		{ label: t('F♯'), diatonic: 3, chromatic: 6 },
		{ label: t('G♭'), diatonic: -3, chromatic: -6 },
		{ label: 'G', diatonic: -3, chromatic: -5 },
		{ label: t('G♯'), diatonic: -3, chromatic: -4 },
		{ label: t('A♭'), diatonic: -2, chromatic: -4 },
		{ label: 'A', diatonic: -2, chromatic: -3 },
		{ label: t('A♯'), diatonic: -2, chromatic: -2 },
		{ label: t('B♭'), diatonic: -1, chromatic: -2 },
		{ label: t('B'), diatonic: -1, chromatic: -1 },
		{ label: t('B♯'), diatonic: -1, chromatic: 0 },
	]
}

/**
 * Return the pitch class of a chromatic interval.
 * @param chromatic Signed semitone interval.
 */
export function pitchClass(chromatic: number): number {
	return ((chromatic % 12) + 12) % 12
}

/**
 * Find an exactly representable spelling.
 * @param value Stored transposition.
 */
export function findSpelling(value: Transposition): Spelling | undefined {
	return spellings().find(
		(item) =>
			item.diatonic === value.diatonic && item.chromatic === value.chromatic,
	)
}

/**
 * Format a transposition, falling back to its exact stored values.
 * @param value Stored transposition.
 * @param style Octave presentation style.
 */
export function formatTransposition(
	value: Transposition,
	style: 'compact' | 'verbose' = 'compact',
): string {
	const spelling = findSpelling(value)
	if (!spelling) {
		// prettier-ignore
		return t('Diatonic: {diatonic}, chromatic: {chromatic}, octave: {octave}', value)
	}
	if (value.octave === 0) {
		return spelling.label
	}
	if (style === 'compact') {
		const suffix =
			value.octave === 1
				? '8va'
				: value.octave === -1
					? '8vb'
					: value.octave === 2
						? '15ma'
						: value.octave === -2
							? '15mb'
							: null
		if (suffix) {
			return `${spelling.label} ${suffix}`
		}
	}
	const count = Math.abs(value.octave)
	// prettier-ignore
	return value.octave > 0
		? n('{note}, %n octave higher', '{note}, %n octaves higher', count, { note: spelling.label })
		: n('{note}, %n octave lower', '{note}, %n octaves lower', count, { note: spelling.label })
}
