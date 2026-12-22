import type { MusicalKey, MusicalKeyMode } from '@/types/musicalKey'

export const MIN_KEY_FIFTH = -7
export const MAX_KEY_FIFTH = 8

interface KeyNames {
	major: string
	minor: string
}

interface KeySignature {
	fifth: number
	en: KeyNames
	de: KeyNames
}

export const KEY_SIGNATURES: readonly KeySignature[] = [
	{ fifth: -7, en: { major: 'C♭', minor: 'A♭' }, de: { major: 'Ces', minor: 'as' } },
	{ fifth: -6, en: { major: 'G♭', minor: 'E♭' }, de: { major: 'Ges', minor: 'es' } },
	{ fifth: -5, en: { major: 'D♭', minor: 'B♭' }, de: { major: 'Des', minor: 'b' } },
	{ fifth: -4, en: { major: 'A♭', minor: 'F' }, de: { major: 'As', minor: 'f' } },
	{ fifth: -3, en: { major: 'E♭', minor: 'C' }, de: { major: 'Es', minor: 'c' } },
	{ fifth: -2, en: { major: 'B♭', minor: 'G' }, de: { major: 'B', minor: 'g' } },
	{ fifth: -1, en: { major: 'F', minor: 'D' }, de: { major: 'F', minor: 'd' } },
	{ fifth: 0, en: { major: 'C', minor: 'A' }, de: { major: 'C', minor: 'a' } },
	{ fifth: 1, en: { major: 'G', minor: 'E' }, de: { major: 'G', minor: 'e' } },
	{ fifth: 2, en: { major: 'D', minor: 'B' }, de: { major: 'D', minor: 'h' } },
	{ fifth: 3, en: { major: 'A', minor: 'F♯' }, de: { major: 'A', minor: 'fis' } },
	{ fifth: 4, en: { major: 'E', minor: 'C♯' }, de: { major: 'E', minor: 'cis' } },
	{ fifth: 5, en: { major: 'B', minor: 'G♯' }, de: { major: 'H', minor: 'gis' } },
	{ fifth: 6, en: { major: 'F♯', minor: 'D♯' }, de: { major: 'Fis', minor: 'dis' } },
	{ fifth: 7, en: { major: 'C♯', minor: 'A♯' }, de: { major: 'Cis', minor: 'ais' } },
	{ fifth: 8, en: { major: 'G♯', minor: 'E♯' }, de: { major: 'Gis', minor: 'eis' } },
]

const KEY_MODES: readonly MusicalKeyMode[] = ['major', 'minor']

export const MUSICAL_KEYS: readonly MusicalKey[] = KEY_SIGNATURES.flatMap((signature) => KEY_MODES.map((mode) => ({
	fifth: signature.fifth,
	mode,
})))

/**
 * Check whether a value represents a supported musical key.
 *
 * @param value The value to validate
 * @return Whether the value is a valid musical key
 */
export function isMusicalKey(value: unknown): value is MusicalKey {
	if (typeof value !== 'object' || value === null || Array.isArray(value)) {
		return false
	}

	const key = value as Record<string, unknown>

	const fields = Object.keys(key)

	return fields.length === 2
		&& fields.includes('fifth')
		&& fields.includes('mode')
		&& typeof key.fifth === 'number'
		&& Number.isInteger(key.fifth)
		&& key.fifth >= MIN_KEY_FIFTH
		&& key.fifth <= MAX_KEY_FIFTH
		&& (key.mode === 'major' || key.mode === 'minor')
}

/**
 * Compare musical keys while preserving enharmonic spelling.
 *
 * @param first The first key
 * @param second The second key
 * @return Whether both keys are identical
 */
export function musicalKeysEqual(
	first: MusicalKey | null,
	second: MusicalKey | null,
): boolean {
	if (first === null || second === null) {
		return first === second
	}

	return first.fifth === second.fifth
		&& first.mode === second.mode
}

export type MusicalKeyNotation = 'de' | 'en'

export type MusicalKeyFormat = 'picker' | 'compact' | 'full'

/**
 * Determine the musical notation system from a language code.
 *
 * @param language The application language code
 * @return Musical notation system
 */
export function getMusicalKeyNotation(language: string): MusicalKeyNotation {
	const primaryLanguage = language.toLowerCase().split(/[-_]/)[0]

	return primaryLanguage === 'de' ? 'de' : 'en'
}

/**
 * Format a musical key using the selected notation system.
 *
 * @param key The musical key
 * @param notation The musical notation system
 * @param format The desired display format
 * @return Formatted musical key or an empty string
 */
export function formatMusicalKey(
	key: MusicalKey | null | undefined,
	notation: MusicalKeyNotation,
	format: MusicalKeyFormat = 'compact',
): string {
	if (!isMusicalKey(key)) {
		return ''
	}

	const signature = KEY_SIGNATURES.find((entry) => entry.fifth === key.fifth)

	if (!signature) {
		return ''
	}

	const name = signature[notation][key.mode]

	if (format === 'picker') {
		return name
	}

	if (notation === 'de') {
		if (key.mode === 'minor') {
			return `${name}-Moll`
		}

		return format === 'full' ? `${name}-Dur` : name
	}

	if (format === 'full') {
		return `${name} ${key.mode}`
	}

	return key.mode === 'minor' ? `${name}m` : name
}

/**
 * Circle of fifths positions, starting at C major / A minor
 * and progressing clockwise.
 *
 * Positions with two values contain enharmonic alternatives.
 * The first value represents the primary spelling.
 */
export const CIRCLE_OF_FIFTHS = [
	[0],
	[1],
	[2],
	[3],
	[4],
	[5, -7],
	[6, -6],
	[7, -5],
	[-4, 8],
	[-3],
	[-2],
	[-1],
] as const

/**
 * Get the circle position of a musical key.
 *
 * @param key The musical key
 * @return Position from 0 to 11, or -1 for an invalid key
 */
export function getCirclePosition(key: MusicalKey): number {
	if (!isMusicalKey(key)) {
		return -1
	}

	return CIRCLE_OF_FIFTHS.findIndex((position: readonly number[]) => position.includes(key.fifth))
}

/**
 * Compare musical keys in clockwise circle-of-fifths order.
 *
 * Major keys precede their relative minor keys at each position.
 * Enharmonic spellings remain distinct and adjacent within each mode.
 * Missing and invalid values sort before valid musical keys.
 *
 * @param first The first value to compare
 * @param second The second value to compare
 * @return Negative, zero or positive comparison result
 */
export function compareMusicalKeys(
	first: unknown,
	second: unknown,
): number {
	if (!isMusicalKey(first)) {
		return isMusicalKey(second) ? -1 : 0
	}

	if (!isMusicalKey(second)) {
		return 1
	}

	const firstPosition = getCirclePosition(first)
	const secondPosition = getCirclePosition(second)

	if (firstPosition !== secondPosition) {
		return firstPosition - secondPosition
	}

	if (first.mode !== second.mode) {
		return first.mode === 'major' ? -1 : 1
	}

	const signatures: readonly number[] = CIRCLE_OF_FIFTHS[firstPosition]

	return signatures.indexOf(first.fifth)
		- signatures.indexOf(second.fifth)
}

/**
 * Return searchable names for a musical key in both notation systems.
 *
 * Includes compact and full names as well as ASCII accidental spellings.
 * Enharmonic alternatives are not added implicitly.
 *
 * @param value The musical key to represent
 * @return Searchable key names, or an empty string for invalid values
 */
export function getMusicalKeySearchText(value: unknown): string {
	if (!isMusicalKey(value)) {
		return ''
	}

	const names = [
		formatMusicalKey(value, 'de', 'compact'),
		formatMusicalKey(value, 'de', 'full'),
		formatMusicalKey(value, 'en', 'compact'),
		formatMusicalKey(value, 'en', 'full'),
	]

	const asciiNames = names.map((name) => {
		return name.replace(/♯/g, '#').replace(/♭/g, 'b')
	})

	return [...new Set([...names, ...asciiNames])].join('\n')
}
