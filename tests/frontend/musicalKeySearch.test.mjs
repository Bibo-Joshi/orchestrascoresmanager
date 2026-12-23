import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	formatMusicalKey,
	getMusicalKeySearchText,
	MUSICAL_KEYS,
} from '../../src/utils/musicalKeyUtils.ts'

test('All 32 musical keys have searchable names', () => {
	for (const key of MUSICAL_KEYS) {
		assert.notEqual(getMusicalKeySearchText(key), '')
	}
})

test('All keys include compact and full names in both notation systems', () => {
	for (const key of MUSICAL_KEYS) {
		const names = getMusicalKeySearchText(key).split('\n')

		for (const notation of ['de', 'en']) {
			for (const format of ['compact', 'full']) {
				assert.ok(names.includes(formatMusicalKey(key, notation, format)))
			}
		}
	}
})

test('Sharp keys support Unicode and ASCII notation', () => {
	const names = getMusicalKeySearchText({
		fifth: 6,
		mode: 'major',
	}).split('\n')

	for (const name of [
		'Fis',
		'Fis-Dur',
		'F♯',
		'F♯ major',
		'F#',
		'F# major',
	]) {
		assert.ok(names.includes(name), name)
	}
})

test('Flat keys support Unicode and ASCII notation', () => {
	const names = getMusicalKeySearchText({
		fifth: -6,
		mode: 'major',
	}).split('\n')

	for (const name of [
		'Ges',
		'Ges-Dur',
		'G♭',
		'G♭ major',
		'Gb',
		'Gb major',
	]) {
		assert.ok(names.includes(name), name)
	}
})

test('Minor keys support German and international notation', () => {
	const names = getMusicalKeySearchText({
		fifth: 8,
		mode: 'minor',
	}).split('\n')

	for (const name of [
		'eis-Moll',
		'E♯m',
		'E♯ minor',
		'E#m',
		'E# minor',
	]) {
		assert.ok(names.includes(name), name)
	}

	assert.ok(getMusicalKeySearchText({ fifth: -4, mode: 'minor' })
		.split('\n')
		.includes('Fm'))
})

test('German B and H preserve their international equivalents', () => {
	const b = getMusicalKeySearchText({
		fifth: -2,
		mode: 'major',
	}).split('\n')

	const h = getMusicalKeySearchText({
		fifth: 5,
		mode: 'major',
	}).split('\n')

	assert.ok(b.includes('B-Dur'))
	assert.ok(b.includes('B♭ major'))
	assert.ok(b.includes('Bb major'))

	assert.ok(h.includes('H-Dur'))
	assert.ok(h.includes('B major'))

	assert.ok(!b.includes('H-Dur'))
	assert.ok(!h.includes('B-Dur'))
})

test('Enharmonic alternatives are not added to search names', () => {
	const fis = getMusicalKeySearchText({
		fifth: 6,
		mode: 'major',
	}).split('\n')

	const ges = getMusicalKeySearchText({
		fifth: -6,
		mode: 'major',
	}).split('\n')

	assert.ok(!fis.includes('Ges'))
	assert.ok(!fis.includes('Gb'))

	assert.ok(!ges.includes('Fis'))
	assert.ok(!ges.includes('F#'))
})

test('Search names contain no duplicates or internal metadata', () => {
	for (const key of MUSICAL_KEYS) {
		const text = getMusicalKeySearchText(key)
		const names = text.split('\n')

		assert.equal(names.length, new Set(names).size)
		assert.ok(!text.includes('fifth'))
		assert.ok(!text.includes('mode'))
		assert.ok(!text.includes('[object Object]'))
	}
})

test('Missing and invalid keys produce empty search text', () => {
	for (const value of [
		null,
		undefined,
		{},
		[],
		'C',
		132,
		{ fifth: 9, mode: 'major' },
		{ fifth: 0, mode: 'dorian' },
	]) {
		assert.equal(getMusicalKeySearchText(value), '')
	}
})

test('Search name generation does not mutate musical keys', () => {
	for (const key of MUSICAL_KEYS) {
		const frozenKey = Object.freeze({ ...key })

		getMusicalKeySearchText(frozenKey)

		assert.deepEqual(frozenKey, key)
	}
})
