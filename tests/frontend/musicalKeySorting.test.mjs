import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	compareMusicalKeys,
	MUSICAL_KEYS,
} from '../../src/utils/musicalKeyUtils.ts'

const expectedOrder = [
	[0, 'major'],
	[0, 'minor'],
	[1, 'major'],
	[1, 'minor'],
	[2, 'major'],
	[2, 'minor'],
	[3, 'major'],
	[3, 'minor'],
	[4, 'major'],
	[4, 'minor'],
	[5, 'major'],
	[-7, 'major'],
	[5, 'minor'],
	[-7, 'minor'],
	[6, 'major'],
	[-6, 'major'],
	[6, 'minor'],
	[-6, 'minor'],
	[7, 'major'],
	[-5, 'major'],
	[7, 'minor'],
	[-5, 'minor'],
	[-4, 'major'],
	[8, 'major'],
	[-4, 'minor'],
	[8, 'minor'],
	[-3, 'major'],
	[-3, 'minor'],
	[-2, 'major'],
	[-2, 'minor'],
	[-1, 'major'],
	[-1, 'minor'],
].map(([fifth, mode]) => ({ fifth, mode }))

test('Ascending sorting follows the complete circle of fifths', () => {
	assert.deepEqual(
		[...MUSICAL_KEYS].sort(compareMusicalKeys),
		expectedOrder,
	)
})

test('Descending sorting reverses the complete circle of fifths', () => {
	assert.deepEqual(
		[...MUSICAL_KEYS].sort((a, b) => compareMusicalKeys(b, a)),
		[...expectedOrder].reverse(),
	)
})

test('All 1024 pairwise comparisons match the expected order', () => {
	for (const [i, first] of expectedOrder.entries()) {
		for (const [j, second] of expectedOrder.entries()) {
			assert.equal(
				Math.sign(compareMusicalKeys(first, second)),
				Math.sign(i - j),
			)
		}
	}
})

test('Musical key comparison is transitive', () => {
	for (const first of MUSICAL_KEYS) {
		for (const second of MUSICAL_KEYS) {
			for (const third of MUSICAL_KEYS) {
				if (compareMusicalKeys(first, second) <= 0
					&& compareMusicalKeys(second, third) <= 0) {
					assert.ok(compareMusicalKeys(first, third) <= 0)
				}
			}
		}
	}
})

test('Enharmonic spellings are distinct and adjacent', () => {
	const pairs = [
		[5, -7],
		[6, -6],
		[7, -5],
		[-4, 8],
	]

	const sorted = [...MUSICAL_KEYS].sort(compareMusicalKeys)

	for (const [first, second] of pairs) {
		for (const mode of ['major', 'minor']) {
			const a = { fifth: first, mode }
			const b = { fifth: second, mode }

			assert.ok(compareMusicalKeys(a, b) < 0)
			assert.ok(compareMusicalKeys(b, a) > 0)

			const firstIndex = sorted.findIndex((key) => compareMusicalKeys(key, a) === 0)

			const secondIndex = sorted.findIndex((key) => compareMusicalKeys(key, b) === 0)

			assert.equal(secondIndex, firstIndex + 1)
		}
	}
})

test('Equal musical keys compare as equal regardless of identity', () => {
	for (const key of MUSICAL_KEYS) {
		assert.equal(compareMusicalKeys(key, { ...key }), 0)
	}
})

test('Missing and invalid values sort before valid musical keys', () => {
	const invalidValues = [
		null,
		undefined,
		{},
		[],
		'C',
		132,
		{ fifth: 9, mode: 'major' },
		{ fifth: 0, mode: 'dorian' },
	]

	for (const invalid of invalidValues) {
		for (const key of MUSICAL_KEYS) {
			assert.ok(compareMusicalKeys(invalid, key) < 0)
			assert.ok(compareMusicalKeys(key, invalid) > 0)
		}

		for (const otherInvalid of invalidValues) {
			assert.equal(compareMusicalKeys(invalid, otherInvalid), 0)
		}
	}
})

test('Incomplete score collections sort correctly', () => {
	const keys = [
		{ fifth: -3, mode: 'major' },
		{ fifth: -2, mode: 'major' },
		{ fifth: 6, mode: 'major' },
		{ fifth: 8, mode: 'minor' },
		{ fifth: -4, mode: 'minor' },
		null,
	]

	assert.deepEqual(
		[...keys].sort(compareMusicalKeys),
		[
			null,
			keys[2],
			keys[4],
			keys[3],
			keys[0],
			keys[1],
		],
	)
})

test('Comparison does not mutate musical keys', () => {
	const keys = MUSICAL_KEYS.map((key) => Object.freeze({ ...key }))
	const snapshot = structuredClone(keys)

	const sorted = [...keys].sort(compareMusicalKeys)

	assert.deepEqual(keys, snapshot)
	assert.deepEqual(sorted, expectedOrder)
})
