import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	isValidBpm,
	MAX_BPM,
	MIN_BPM,
	parseBpmInput,
} from '../../src/utils/bpmUtils.ts'

test('BPM limits match the backend requirements', () => {
	assert.equal(MIN_BPM, 40)
	assert.equal(MAX_BPM, 280)
})

test('All 241 supported integer BPM values are accepted', () => {
	for (let bpm = MIN_BPM; bpm <= MAX_BPM; bpm++) {
		assert.equal(isValidBpm(bpm), true)

		assert.deepEqual(
			parseBpmInput(bpm),
			{ valid: true, value: bpm },
		)

		assert.deepEqual(
			parseBpmInput(String(bpm)),
			{ valid: true, value: bpm },
		)
	}
})

test('Empty input explicitly clears the BPM value', () => {
	for (const value of [null, undefined, '', ' ', '\t']) {
		assert.deepEqual(
			parseBpmInput(value),
			{ valid: true, value: null },
		)
	}
})

test('Whitespace and leading zeros are normalized', () => {
	for (const value of ['132', ' 132 ', '0132']) {
		assert.deepEqual(
			parseBpmInput(value),
			{ valid: true, value: 132 },
		)
	}
})

test('Out-of-range BPM values are rejected without clamping', () => {
	for (const value of [
		0,
		-120,
		39,
		281,
		1000,
		'0',
		'-120',
		'39',
		'281',
		'1000',
	]) {
		assert.deepEqual(
			parseBpmInput(value),
			{ valid: false },
		)
	}
})

test('Fractional BPM values are rejected without rounding', () => {
	for (const value of [
		39.9,
		40.1,
		132.5,
		279.9,
		280.1,
		'39.9',
		'40.1',
		'132.5',
		'279.9',
		'280.1',
		'132,5',
		'132.0',
	]) {
		assert.deepEqual(
			parseBpmInput(value),
			{ valid: false },
		)
	}
})

test('Unsupported numeric notation is rejected', () => {
	for (const value of [
		'1e2',
		'1E2',
		'0x84',
		'+132',
		'1 32',
	]) {
		assert.deepEqual(
			parseBpmInput(value),
			{ valid: false },
		)
	}
})

test('Invalid values are not interpreted as empty input', () => {
	for (const value of [
		'abc',
		'132 BPM',
		'-',
		'.',
		true,
		false,
		[],
		{},
		NaN,
		Infinity,
		-Infinity,
	]) {
		assert.deepEqual(
			parseBpmInput(value),
			{ valid: false },
		)
	}
})

test('Only integer numbers are valid stored BPM values', () => {
	for (const value of [
		null,
		undefined,
		'132',
		true,
		[],
		39,
		281,
		132.5,
		NaN,
		Infinity,
	]) {
		assert.equal(isValidBpm(value), false)
	}
})
