import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	navigateMusicalKey,
} from '../../src/utils/keyPickerNavigation.ts'
import {
	CIRCLE_OF_FIFTHS,
	MUSICAL_KEYS,
} from '../../src/utils/musicalKeyUtils.ts'

test('Clockwise navigation visits all 16 keys of each ring', () => {
	for (const mode of ['major', 'minor']) {
		let current = { fifth: 0, mode }
		const visited = []

		for (let i = 0; i < 16; i++) {
			visited.push(current.fifth)
			current = navigateMusicalKey(current, 'ArrowRight')
			assert.equal(current.mode, mode)
		}

		assert.deepEqual(visited, CIRCLE_OF_FIFTHS.flat())
		assert.deepEqual(current, { fifth: 0, mode })
	}
})

test('Counterclockwise navigation wraps around the ring', () => {
	const current = { fifth: 0, mode: 'major' }

	assert.deepEqual(
		navigateMusicalKey(current, 'ArrowLeft'),
		{ fifth: -1, mode: 'major' },
	)
})

test('Clockwise and counterclockwise navigation are reversible', () => {
	for (const key of MUSICAL_KEYS) {
		assert.deepEqual(
			navigateMusicalKey(
				navigateMusicalKey(key, 'ArrowRight'),
				'ArrowLeft',
			),
			key,
		)

		assert.deepEqual(
			navigateMusicalKey(
				navigateMusicalKey(key, 'ArrowLeft'),
				'ArrowRight',
			),
			key,
		)
	}
})

test('Vertical navigation preserves enharmonic spelling', () => {
	for (const key of MUSICAL_KEYS) {
		assert.deepEqual(
			navigateMusicalKey(key, 'ArrowUp'),
			{ fifth: key.fifth, mode: 'major' },
		)

		assert.deepEqual(
			navigateMusicalKey(key, 'ArrowDown'),
			{ fifth: key.fifth, mode: 'minor' },
		)
	}
})

test('Home and End preserve the current mode', () => {
	for (const key of MUSICAL_KEYS) {
		assert.deepEqual(
			navigateMusicalKey(key, 'Home'),
			{ fifth: 0, mode: key.mode },
		)

		assert.deepEqual(
			navigateMusicalKey(key, 'End'),
			{ fifth: -1, mode: key.mode },
		)
	}
})

test('Enharmonic alternatives can be reached directly', () => {
	for (const group of CIRCLE_OF_FIFTHS.filter((position) => position.length === 2)) {
		for (const mode of ['major', 'minor']) {
			assert.deepEqual(
				navigateMusicalKey(
					{ fifth: group[0], mode },
					'ArrowRight',
				),
				{ fifth: group[1], mode },
			)
		}
	}
})

test('Unsupported keys do not trigger navigation', () => {
	for (const keyboardKey of [
		'Enter',
		'Escape',
		'Tab',
		' ',
		'Delete',
		'a',
	]) {
		assert.equal(
			navigateMusicalKey(
				{ fifth: 0, mode: 'major' },
				keyboardKey,
			),
			null,
		)
	}
})

test('Navigation does not mutate the original musical key', () => {
	const original = Object.freeze({
		fifth: 6,
		mode: 'major',
	})

	const next = navigateMusicalKey(original, 'ArrowDown')

	assert.deepEqual(original, { fifth: 6, mode: 'major' })
	assert.deepEqual(next, { fifth: 6, mode: 'minor' })
	assert.notEqual(original, next)
})
