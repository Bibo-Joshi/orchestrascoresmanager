import type { MusicalKey } from '@/types/musicalKey'

import { CIRCLE_OF_FIFTHS } from './musicalKeyUtils.ts'

const RING_ORDER: readonly number[] = CIRCLE_OF_FIFTHS.flat()

/**
 * Determine the next focused key without changing the selection.
 *
 * @param current Currently focused key
 * @param keyboardKey Pressed navigation key
 * @return Next focused key or null for unsupported navigation
 */
export function navigateMusicalKey(
	current: MusicalKey,
	keyboardKey: string,
): MusicalKey | null {
	const index = RING_ORDER.indexOf(current.fifth)

	if (index === -1) {
		return null
	}

	switch (keyboardKey) {
		case 'ArrowRight':
			return {
				...current,
				fifth: RING_ORDER[(index + 1) % RING_ORDER.length],
			}
		case 'ArrowLeft':
			return {
				...current,
				fifth: RING_ORDER[
					(index - 1 + RING_ORDER.length) % RING_ORDER.length
				],
			}
		case 'ArrowUp':
			return { ...current, mode: 'major' }
		case 'ArrowDown':
			return { ...current, mode: 'minor' }
		case 'Home':
			return { ...current, fifth: RING_ORDER[0] }
		case 'End':
			return {
				...current,
				fifth: RING_ORDER[RING_ORDER.length - 1],
			}
		default:
			return null
	}
}
