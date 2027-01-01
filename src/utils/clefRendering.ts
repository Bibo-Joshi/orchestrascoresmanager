import type { Clef } from '@/api/generated/openapi/data-contracts'

import { t } from '@/utils/l10n'

const types: Record<string, Record<number, string>> = {
	G: { 1: 'french', 2: 'treble' },
	C: { 1: 'soprano', 2: 'mezzo-soprano', 3: 'alto', 4: 'tenor', 5: 'baritone-c' },
	F: { 3: 'baritone-f', 4: 'bass', 5: 'subbass' },
}

/**
 * Resolve configurations VexFlow can render without losing notation.
 * @param clef Clef configuration.
 */
export function getClefRendering(
	clef: Pick<Clef, 'sign' | 'line' | 'octave'>,
): { type: string; annotation?: string } | undefined {
	const type =
		clef.sign === 'TAB' && clef.line === null
			? 'tab'
			: clef.sign === 'percussion' && clef.line === null
				? 'percussion'
				: types[clef.sign]?.[clef.line ?? 0]
	if (!type) {
		return undefined
	}

	if (clef.octave === 0) {
		return { type }
	}
	const annotation = (
		{ '-2': '15mb', '-1': '8vb', 1: '8va', 2: '15ma' } as Record<number, string>
	)[clef.octave]
	return annotation && ['G', 'F'].includes(clef.sign)
		? { type, annotation }
		: undefined
}

/**
 * Format a clef configuration for display.
 * @param clef Clef configuration.
 */
export function formatClef(clef: Pick<Clef, 'sign' | 'line' | 'octave'>): string {
	const sign =
		clef.sign === 'percussion'
			? t('Percussion')
			: clef.sign === 'TAB'
				? t('Tablature')
				: clef.sign
	const values = {
		sign,
		line: clef.line ?? '–',
		octave: clef.octave,
	}
	return t('Sign: {sign}, line: {line}, octave: {octave}', values)
}
