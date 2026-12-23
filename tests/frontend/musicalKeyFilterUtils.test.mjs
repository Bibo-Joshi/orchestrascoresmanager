import assert from 'node:assert/strict'
import { test } from 'node:test'
import { matchesMusicalKeyFilter } from '../../src/utils/musicalKeyFilterUtils.ts'
import { MUSICAL_KEYS } from '../../src/utils/musicalKeyUtils.ts'

function keyFilter(key, includeEnharmonic = false) {
	return {
		filterType: 'musicalKey',
		type: 'key',
		key,
		includeEnharmonic,
	}
}

const emptyFilter = {
	filterType: 'musicalKey',
	type: 'empty',
}

const notEmptyFilter = {
	filterType: 'musicalKey',
	type: 'notEmpty',
}

test('Inactive filters accept every value', () => {
	for (const value of [...MUSICAL_KEYS, null, undefined, {}]) {
		assert.equal(matchesMusicalKeyFilter(value, null), true)
	}
})

test('All 1024 exact key comparisons preserve spelling and mode', () => {
	for (const selected of MUSICAL_KEYS) {
		for (const candidate of MUSICAL_KEYS) {
			const expected = candidate.fifth === selected.fifth
				&& candidate.mode === selected.mode

			assert.equal(
				matchesMusicalKeyFilter(candidate, keyFilter(selected)),
				expected,
			)
		}
	}
})

test('All 1024 enharmonic comparisons match equivalent keys', () => {
	for (const selected of MUSICAL_KEYS) {
		for (const candidate of MUSICAL_KEYS) {
			const expected = candidate.mode === selected.mode
				&& (candidate.fifth - selected.fifth) % 12 === 0

			assert.equal(
				matchesMusicalKeyFilter(candidate, keyFilter(selected, true)),
				expected,
			)
		}
	}
})

test('Exactly sixteen keys have an enharmonic alternative', () => {
	let count = 0

	for (const selected of MUSICAL_KEYS) {
		const matches = MUSICAL_KEYS.filter((candidate) => {
			return matchesMusicalKeyFilter(candidate, keyFilter(selected, true))
		})

		assert.ok(matches.length === 1 || matches.length === 2)

		if (matches.length === 2) {
			count++
		}
	}

	assert.equal(count, 16)
})

test('Relative major and minor keys remain distinct', () => {
	for (const selected of MUSICAL_KEYS) {
		const oppositeMode = {
			fifth: selected.fifth,
			mode: selected.mode === 'major' ? 'minor' : 'major',
		}

		assert.equal(
			matchesMusicalKeyFilter(oppositeMode, keyFilter(selected, true)),
			false,
		)
	}
})

test('Empty and invalid values are recognized consistently', () => {
	const invalidValues = [
		null,
		undefined,
		{},
		[],
		'C',
		{ fifth: 9, mode: 'major' },
		{ fifth: 0, mode: 'dorian' },
	]

	for (const value of invalidValues) {
		assert.equal(matchesMusicalKeyFilter(value, emptyFilter), true)
		assert.equal(matchesMusicalKeyFilter(value, notEmptyFilter), false)

		for (const selected of MUSICAL_KEYS) {
			assert.equal(
				matchesMusicalKeyFilter(value, keyFilter(selected)),
				false,
			)

			assert.equal(
				matchesMusicalKeyFilter(value, keyFilter(selected, true)),
				false,
			)
		}
	}
})

test('All valid keys match the not-empty filter', () => {
	for (const key of MUSICAL_KEYS) {
		assert.equal(matchesMusicalKeyFilter(key, emptyFilter), false)
		assert.equal(matchesMusicalKeyFilter(key, notEmptyFilter), true)
	}
})

test('Invalid selected keys do not match valid score metadata', () => {
	for (const key of MUSICAL_KEYS) {
		assert.equal(
			matchesMusicalKeyFilter(key, keyFilter({ fifth: 9, mode: 'major' }, true)),
			false,
		)
	}
})

test('Filtering does not mutate keys or filter models', () => {
	const value = Object.freeze({ fifth: 6, mode: 'major' })
	const selected = Object.freeze({ fifth: -6, mode: 'major' })
	const model = Object.freeze(keyFilter(selected, true))

	const snapshot = structuredClone({ value, model })

	assert.equal(matchesMusicalKeyFilter(value, model), true)
	assert.deepEqual({ value, model }, snapshot)
})
