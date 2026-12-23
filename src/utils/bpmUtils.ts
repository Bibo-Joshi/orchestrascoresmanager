export const MIN_BPM = 40
export const MAX_BPM = 280

export type BpmParseResult
	= | { valid: true, value: number | null }
		| { valid: false }

/**
 * Check whether a value is a supported BPM value.
 *
 * @param value The value to validate
 * @return Whether the value is a valid BPM number
 */
export function isValidBpm(value: unknown): value is number {
	return typeof value === 'number'
		&& Number.isInteger(value)
		&& value >= MIN_BPM
		&& value <= MAX_BPM
}

/**
 * Parse a BPM input without rounding or clamping.
 *
 * Empty input represents an explicitly cleared BPM value.
 * Invalid input must not be interpreted as null.
 *
 * @param input The input value
 * @return Parsed BPM value or an invalid result
 */
export function parseBpmInput(input: unknown): BpmParseResult {
	if (input === null || input === undefined) {
		return { valid: true, value: null }
	}

	if (typeof input === 'number') {
		return isValidBpm(input)
			? { valid: true, value: input }
			: { valid: false }
	}

	if (typeof input !== 'string') {
		return { valid: false }
	}

	const text = input.trim()

	if (text === '') {
		return { valid: true, value: null }
	}

	if (!/^\d+$/.test(text)) {
		return { valid: false }
	}

	const value = Number(text)

	return isValidBpm(value)
		? { valid: true, value }
		: { valid: false }
}
