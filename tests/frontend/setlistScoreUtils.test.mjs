import assert from 'node:assert/strict'
import { registerHooks } from 'node:module'
import { test } from 'node:test'

// Replace the Nextcloud translation dependency in this test only.
const hooks = registerHooks({
	resolve(specifier, context, nextResolve) {
		if (specifier === '@/utils/l10n') {
			return {
				url: 'data:text/javascript,export const t = (text) => text',
				shortCircuit: true,
			}
		}

		return nextResolve(specifier, context)
	},
})

const {
	isBreakEntry,
	resolveScoreField,
} = await import('../../src/utils/setlistScoreUtils.ts')

hooks.deregister()

const scoreEntry = {
	scoreId: 1,
	breakDuration: null,
}

const breakEntry = {
	scoreId: null,
	breakDuration: 600,
}

const score = {
	id: 1,
	title: 'Test Score',
	bpm: 134,
	key: { fifth: 6, mode: 'major' },
	difficulty: 3,
	gemaIds: ['12345', '67890'],
	scoreBook: { id: 10, index: 2 },
}

function getScoreBookById(id) {
	return id === 10
		? { id: 10, title: 'Test ScoreBook' }
		: undefined
}

function resolve(field, entry, resolvedScore) {
	return resolveScoreField(
		field,
		entry,
		resolvedScore,
		getScoreBookById,
	)
}

test('Regular score entries and breaks are distinguished', () => {
	assert.equal(isBreakEntry(scoreEntry), false)
	assert.equal(isBreakEntry(breakEntry), true)
	assert.equal(isBreakEntry({
		scoreId: null,
		breakDuration: null,
	}), false)
})

test('All 241 supported BPM values are resolved as numbers', () => {
	for (let bpm = 40; bpm <= 280; bpm++) {
		assert.equal(
			resolve('bpm', scoreEntry, { ...score, bpm }),
			bpm,
		)
	}
})

test('Missing BPM values resolve to null', () => {
	for (const bpm of [null, undefined]) {
		assert.equal(
			resolve('bpm', scoreEntry, { ...score, bpm }),
			null,
		)
	}
})

test('All 32 musical keys are resolved without conversion', () => {
	for (let fifth = -7; fifth <= 8; fifth++) {
		for (const mode of ['major', 'minor']) {
			const key = { fifth, mode }

			assert.deepEqual(
				resolve('key', scoreEntry, { ...score, key }),
				key,
			)
		}
	}
})

test('Enharmonic spellings remain distinct', () => {
	const sharp = resolve('key', scoreEntry, {
		...score,
		key: { fifth: 6, mode: 'major' },
	})

	const flat = resolve('key', scoreEntry, {
		...score,
		key: { fifth: -6, mode: 'major' },
	})

	assert.notDeepEqual(sharp, flat)
})

test('Missing musical keys resolve to null', () => {
	for (const key of [null, undefined]) {
		assert.equal(
			resolve('key', scoreEntry, { ...score, key }),
			null,
		)
	}
})

test('Break entries have no BPM or musical key', () => {
	for (const field of ['bpm', 'key']) {
		assert.equal(resolve(field, breakEntry, null), null)
	}
})

test('Break entries ignore accidentally supplied score metadata', () => {
	for (const field of ['bpm', 'key']) {
		assert.equal(resolve(field, breakEntry, score), null)
	}
})

test('Unresolved score references return null metadata', () => {
	for (const missingScore of [null, undefined]) {
		for (const field of ['bpm', 'key']) {
			assert.equal(
				resolve(field, scoreEntry, missingScore),
				null,
			)
		}
	}
})

test('Resolving metadata does not mutate the source score', () => {
	const immutableScore = Object.freeze({
		...score,
		key: Object.freeze({ ...score.key }),
	})

	assert.equal(resolve('bpm', scoreEntry, immutableScore), 134)
	assert.deepEqual(
		resolve('key', scoreEntry, immutableScore),
		{ fifth: 6, mode: 'major' },
	)
})

test('Existing score information fields remain unchanged', () => {
	assert.equal(resolve('title', scoreEntry, score), 'Test Score')
	assert.equal(resolve('difficulty', scoreEntry, score), 3)
	assert.equal(resolve('bookName', scoreEntry, score), 'Test ScoreBook')
	assert.equal(resolve('bookIndex', scoreEntry, score), 2)
	assert.deepEqual(
		resolve('gemaIds', scoreEntry, score),
		['12345', '67890'],
	)
})

test('Break labels and existing empty fields remain unchanged', () => {
	assert.equal(resolve('title', breakEntry, null), 'Break')

	for (const field of [
		'difficulty',
		'bookName',
		'bookIndex',
		'fcvIndex',
		'gemaIds',
	]) {
		assert.equal(resolve(field, breakEntry, null), null)
	}
})

test('Direct folder collection indices remain unchanged', () => {
	assert.equal(
		resolveScoreField(
			'fcvIndex',
			scoreEntry,
			score,
			getScoreBookById,
			new Map([[1, 5]]),
			new Map(),
		),
		5,
	)
})

test('Indirect score book indices remain unchanged', () => {
	assert.equal(
		resolveScoreField(
			'fcvIndex',
			scoreEntry,
			score,
			getScoreBookById,
			new Map(),
			new Map([[10, 4]]),
		),
		'4.2',
	)
})
