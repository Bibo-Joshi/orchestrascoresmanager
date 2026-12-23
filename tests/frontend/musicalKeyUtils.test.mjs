import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	CIRCLE_OF_FIFTHS,
	formatMusicalKey,
	getCirclePosition,
	getMusicalKeyNotation,
	isMusicalKey,
	KEY_SIGNATURES,
	MUSICAL_KEYS,
	musicalKeysEqual,
} from '../../src/utils/musicalKeyUtils.ts'

test('All 32 musical keys are unique and valid', () => {
	assert.equal(KEY_SIGNATURES.length, 16)
	assert.equal(MUSICAL_KEYS.length, 32)

	assert.equal(
		new Set(MUSICAL_KEYS.map((key) => `${key.fifth}:${key.mode}`)).size,
		32,
	)

	for (const key of MUSICAL_KEYS) {
		assert.equal(isMusicalKey(key), true)
	}
})

test('Invalid musical keys are rejected', () => {
	const invalid = [
		null,
		undefined,
		[],
		{},
		'C',
		132,
		true,
		{ fifth: -8, mode: 'major' },
		{ fifth: 9, mode: 'minor' },
		{ fifth: 1.5, mode: 'major' },
		{ fifth: '6', mode: 'major' },
		{ fifth: NaN, mode: 'major' },
		{ fifth: Infinity, mode: 'minor' },
		{ fifth: true, mode: 'minor' },
		{ fifth: 0, mode: 'dorian' },
		{ fifth: 0, mode: 'MAJOR' },
		{ fifth: 0 },
		{ mode: 'minor' },
		{ fifth: 0, mode: 'major', extra: true },
	]

	for (const value of invalid) {
		assert.equal(isMusicalKey(value), false)
	}
})

test('Musical key equality preserves enharmonic spelling', () => {
	for (const first of MUSICAL_KEYS) {
		for (const second of MUSICAL_KEYS) {
			const expected
				= first.fifth === second.fifth
					&& first.mode === second.mode

			assert.equal(
				musicalKeysEqual(first, { ...second }),
				expected,
			)
		}

		assert.equal(musicalKeysEqual(first, null), false)
		assert.equal(musicalKeysEqual(null, first), false)
	}

	assert.equal(musicalKeysEqual(null, null), true)
})

test('Circle of fifths contains all 16 signatures', () => {
	assert.equal(CIRCLE_OF_FIFTHS.length, 12)

	const fifths = CIRCLE_OF_FIFTHS.flat()

	assert.equal(fifths.length, 16)
	assert.equal(new Set(fifths).size, 16)

	assert.deepEqual(
		[...fifths].sort((a, b) => a - b),
		Array.from({ length: 16 }, (_, i) => i - 7),
	)

	assert.equal(
		CIRCLE_OF_FIFTHS.filter((position) => position.length === 2).length,
		4,
	)
})

test('Every musical key has the correct circle position', () => {
	for (const key of MUSICAL_KEYS) {
		assert.equal(
			getCirclePosition(key),
			((key.fifth % 12) + 12) % 12,
		)
	}
})

test('Invalid musical keys have no circle position', () => {
	assert.equal(getCirclePosition(null), -1)
	assert.equal(getCirclePosition(undefined), -1)
	assert.equal(getCirclePosition({ fifth: 9, mode: 'major' }), -1)
	assert.equal(getCirclePosition({ fifth: 0, mode: 'dorian' }), -1)
})

test('Notation system follows the application language', () => {
	for (const language of [
		'de',
		'de_DE',
		'de-DE',
		'de_AT',
		'de_CH',
		'DE-de',
	]) {
		assert.equal(getMusicalKeyNotation(language), 'de')
	}

	for (const language of [
		'en',
		'en_GB',
		'fr',
		'it',
		'es',
	]) {
		assert.equal(getMusicalKeyNotation(language), 'en')
	}
})

test('All keys support every notation and display format', () => {
	for (const key of MUSICAL_KEYS) {
		for (const notation of ['de', 'en']) {
			for (const format of ['picker', 'compact', 'full']) {
				assert.notEqual(
					formatMusicalKey(key, notation, format),
					'',
				)
			}
		}
	}
})

test('German and international notation differ correctly', () => {
	assert.equal(formatMusicalKey({ fifth: 5, mode: 'major' }, 'de'), 'H')
	assert.equal(formatMusicalKey({ fifth: 5, mode: 'major' }, 'en'), 'B')

	assert.equal(formatMusicalKey({ fifth: -2, mode: 'major' }, 'de'), 'B')
	assert.equal(formatMusicalKey({ fifth: -2, mode: 'major' }, 'en'), 'B♭')

	assert.equal(formatMusicalKey({ fifth: 6, mode: 'major' }, 'de'), 'Fis')
	assert.equal(formatMusicalKey({ fifth: -6, mode: 'major' }, 'de'), 'Ges')

	assert.equal(formatMusicalKey({ fifth: 8, mode: 'minor' }, 'de'), 'eis-Moll')
	assert.equal(formatMusicalKey({ fifth: 8, mode: 'minor' }, 'en'), 'E♯m')

	assert.equal(formatMusicalKey({ fifth: 8, mode: 'minor' }, 'de', 'picker'), 'eis')
	assert.equal(formatMusicalKey({ fifth: 8, mode: 'minor' }, 'en', 'full'), 'E♯ minor')
})

test('Missing and invalid keys are formatted as empty strings', () => {
	assert.equal(formatMusicalKey(null, 'de'), '')
	assert.equal(formatMusicalKey(undefined, 'en'), '')
	assert.equal(formatMusicalKey({ fifth: 9, mode: 'major' }, 'en'), '')
	assert.equal(formatMusicalKey({ fifth: 0, mode: 'dorian' }, 'de'), '')
})
