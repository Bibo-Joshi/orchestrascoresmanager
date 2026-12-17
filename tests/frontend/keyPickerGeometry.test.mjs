import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	annularSectorPath,
	CENTER,
	CENTER_RADIUS,
	createKeyPickerGeometry,
	INNER_RADIUS,
	MIDDLE_RADIUS,
	OUTER_RADIUS,
	polarPoint,
	VIEWBOX_SIZE,
} from '../../src/utils/keyPickerGeometry.ts'
import {
	getCirclePosition,
	MUSICAL_KEYS,
} from '../../src/utils/musicalKeyUtils.ts'

const EPSILON = 1e-9

function approximatelyEqual(actual, expected) {
	assert.ok(
		Math.abs(actual - expected) < EPSILON,
		`Expected ${actual} to equal ${expected}`,
	)
}

function distanceFromCenter(point) {
	return Math.hypot(
		point.x - CENTER,
		point.y - CENTER,
	)
}

test('Geometry dimensions define correctly ordered rings', () => {
	assert.equal(VIEWBOX_SIZE, 320)
	assert.equal(CENTER, 160)

	assert.ok(CENTER_RADIUS < INNER_RADIUS)
	assert.ok(INNER_RADIUS < MIDDLE_RADIUS)
	assert.ok(MIDDLE_RADIUS < OUTER_RADIUS)
	assert.ok(OUTER_RADIUS < CENTER)
})

test('Polar coordinates follow clockwise SVG orientation', () => {
	const positions = [
		[0, 160, 60],
		[Math.PI / 2, 260, 160],
		[Math.PI, 160, 260],
		[3 * Math.PI / 2, 60, 160],
		[2 * Math.PI, 160, 60],
	]

	for (const [angle, x, y] of positions) {
		const point = polarPoint(100, angle)

		approximatelyEqual(point.x, x)
		approximatelyEqual(point.y, y)
	}
})

test('Annular sector paths contain finite SVG coordinates', () => {
	const path = annularSectorPath(
		INNER_RADIUS,
		MIDDLE_RADIUS,
		0,
		Math.PI / 6,
	)

	assert.ok(path.startsWith('M '))
	assert.ok(path.endsWith(' Z'))
	assert.equal(path.includes('NaN'), false)
	assert.equal(path.includes('Infinity'), false)
	assert.equal(path.match(/\bA\b/g)?.length, 2)
})

test('Geometry contains twelve positions and all 32 musical keys', () => {
	const groups = createKeyPickerGeometry()
	const segments = groups.flatMap((group) => group.segments)

	assert.equal(groups.length, 12)
	assert.equal(segments.length, 32)
	assert.equal(new Set(segments.map((s) => s.id)).size, 32)

	const expected = MUSICAL_KEYS.map((key) => `${key.fifth}-${key.mode}`).sort()

	assert.deepEqual(
		segments.map((segment) => segment.id).sort(),
		expected,
	)

	for (const segment of segments) {
		assert.equal(
			segment.position,
			getCirclePosition(segment.key),
		)
	}
})

test('Exactly four positions contain enharmonic alternatives', () => {
	const groups = createKeyPickerGeometry()

	assert.deepEqual(
		groups.filter((group) => group.enharmonic)
			.map((group) => group.position),
		[5, 6, 7, 8],
	)

	for (const group of groups) {
		assert.equal(
			group.segments.length,
			group.enharmonic ? 4 : 2,
		)

		for (const segment of group.segments) {
			assert.equal(
				segment.enharmonic,
				group.enharmonic,
			)
		}
	}
})

test('Normal and enharmonic segments have correct angular widths', () => {
	for (const group of createKeyPickerGeometry()) {
		const expectedWidth = group.enharmonic
			? Math.PI / 12
			: Math.PI / 6

		for (const segment of group.segments) {
			approximatelyEqual(
				segment.endAngle - segment.startAngle,
				expectedWidth,
			)
		}
	}
})

test('Both rings cover a complete circle without angular overlaps', () => {
	const segments = createKeyPickerGeometry()
		.flatMap((group) => group.segments)

	for (const mode of ['major', 'minor']) {
		const ring = segments
			.filter((segment) => segment.key.mode === mode)
			.sort((a, b) => a.startAngle - b.startAngle)

		assert.equal(ring.length, 16)

		for (let i = 1; i < ring.length; i++) {
			approximatelyEqual(
				ring[i - 1].endAngle,
				ring[i].startAngle,
			)
		}

		approximatelyEqual(
			ring.at(-1).endAngle - ring[0].startAngle,
			2 * Math.PI,
		)
	}
})

test('Relative major and minor keys are radially aligned', () => {
	const segments = createKeyPickerGeometry()
		.flatMap((group) => group.segments)

	for (const major of segments.filter((segment) => segment.key.mode === 'major')) {
		const minor = segments.find((segment) => segment.key.mode === 'minor'
			&& segment.key.fifth === major.key.fifth)

		assert.ok(minor)

		approximatelyEqual(
			major.startAngle,
			minor.startAngle,
		)

		approximatelyEqual(
			major.endAngle,
			minor.endAngle,
		)
	}
})

test('Labels are positioned inside their respective rings', () => {
	const segments = createKeyPickerGeometry()
		.flatMap((group) => group.segments)

	for (const segment of segments) {
		const radius = distanceFromCenter(segment.label)

		if (segment.key.mode === 'major') {
			assert.ok(radius > MIDDLE_RADIUS)
			assert.ok(radius < OUTER_RADIUS)
			assert.ok(segment.accidentalLabel)

			const accidentalRadius = distanceFromCenter(segment.accidentalLabel)

			assert.ok(accidentalRadius > MIDDLE_RADIUS)
			assert.ok(accidentalRadius < radius)
		} else {
			assert.ok(radius > INNER_RADIUS)
			assert.ok(radius < MIDDLE_RADIUS)
			assert.equal(segment.accidentalLabel, null)
		}
	}
})

test('All group and segment paths contain valid finite coordinates', () => {
	for (const group of createKeyPickerGeometry()) {
		const paths = [
			group.majorPath,
			group.minorPath,
			...group.segments.map((segment) => segment.path),
		]

		for (const path of paths) {
			assert.ok(path.startsWith('M '))
			assert.ok(path.endsWith(' Z'))
			assert.equal(path.includes('NaN'), false)
			assert.equal(path.includes('Infinity'), false)
		}
	}
})

test('Geometry generation is deterministic and independent', () => {
	const first = createKeyPickerGeometry()
	const second = createKeyPickerGeometry()

	assert.deepEqual(first, second)
	assert.notEqual(first, second)
	assert.notEqual(first[0], second[0])
	assert.notEqual(
		first[0].segments[0].key,
		second[0].segments[0].key,
	)
})
