import type { MusicalKey } from '@/types/musicalKey'

import { CIRCLE_OF_FIFTHS } from './musicalKeyUtils.ts'

export const VIEWBOX_SIZE = 320
export const CENTER = VIEWBOX_SIZE / 2

export const OUTER_RADIUS = 154
export const MIDDLE_RADIUS = 103
export const INNER_RADIUS = 55
export const CENTER_RADIUS = 52

const POSITION_ANGLE = Math.PI / 6
const SEGMENT_GAP = 0.009

export interface Point {
	x: number
	y: number
}

export interface KeyPickerSegment {
	id: string
	key: MusicalKey
	position: number
	enharmonic: boolean
	startAngle: number
	endAngle: number
	path: string
	label: Point
	accidentalLabel: Point | null
}

export interface KeyPickerGroup {
	position: number
	enharmonic: boolean
	majorPath: string
	minorPath: string
	segments: KeyPickerSegment[]
}

/**
 * Convert polar coordinates into SVG coordinates.
 *
 * @param radius Distance from the center
 * @param angle Clockwise angle from the top
 * @return SVG coordinates
 */
export function polarPoint(radius: number, angle: number): Point {
	return {
		x: CENTER + radius * Math.sin(angle),
		y: CENTER - radius * Math.cos(angle),
	}
}

/**
 * Create an SVG path for an annular sector.
 *
 * @param innerRadius Inner radius
 * @param outerRadius Outer radius
 * @param startAngle Start angle
 * @param endAngle End angle
 * @return SVG path
 */
export function annularSectorPath(
	innerRadius: number,
	outerRadius: number,
	startAngle: number,
	endAngle: number,
): string {
	const outerStart = polarPoint(outerRadius, startAngle)
	const outerEnd = polarPoint(outerRadius, endAngle)
	const innerStart = polarPoint(innerRadius, startAngle)
	const innerEnd = polarPoint(innerRadius, endAngle)

	return [
		`M ${outerStart.x} ${outerStart.y}`,
		`A ${outerRadius} ${outerRadius} 0 0 1 ${outerEnd.x} ${outerEnd.y}`,
		`L ${innerEnd.x} ${innerEnd.y}`,
		`A ${innerRadius} ${innerRadius} 0 0 0 ${innerStart.x} ${innerStart.y}`,
		'Z',
	].join(' ')
}

/**
 * Generate the twelve circle positions and all 32 key segments.
 *
 * @return Circle of fifths geometry
 */
export function createKeyPickerGeometry(): KeyPickerGroup[] {
	return CIRCLE_OF_FIFTHS.map((fifths, position) => {
		const start = (position - 0.5) * POSITION_ANGLE
		const end = start + POSITION_ANGLE
		const enharmonic = fifths.length === 2
		const segmentAngle = POSITION_ANGLE / fifths.length

		const segments: KeyPickerSegment[] = []

		for (const mode of ['major', 'minor'] as const) {
			const major = mode === 'major'
			const innerRadius = major ? MIDDLE_RADIUS : INNER_RADIUS
			const outerRadius = major ? OUTER_RADIUS : MIDDLE_RADIUS

			fifths.forEach((fifth, index) => {
				const startAngle = start + index * segmentAngle
				const endAngle = startAngle + segmentAngle
				const middleAngle = (startAngle + endAngle) / 2

				segments.push({
					id: `${fifth}-${mode}`,
					key: { fifth, mode },
					position,
					enharmonic,
					startAngle,
					endAngle,
					path: annularSectorPath(
						innerRadius,
						outerRadius,
						startAngle + SEGMENT_GAP,
						endAngle - SEGMENT_GAP,
					),
					label: polarPoint(
						major ? 133 : 80,
						middleAngle,
					),
					accidentalLabel: major
						? polarPoint(116, middleAngle)
						: null,
				})
			})
		}

		return {
			position,
			enharmonic,
			majorPath: annularSectorPath(
				MIDDLE_RADIUS,
				OUTER_RADIUS,
				start + SEGMENT_GAP,
				end - SEGMENT_GAP,
			),
			minorPath: annularSectorPath(
				INNER_RADIUS,
				MIDDLE_RADIUS,
				start + SEGMENT_GAP,
				end - SEGMENT_GAP,
			),
			segments,
		}
	})
}
