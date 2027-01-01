import type {
	ClefApiPostClefPayload,
	PartVariant,
} from '@/api/generated/openapi/data-contracts'
import type { Transposition } from '@/utils/musicalTerms'

export interface VariantDraft {
	key: string
	notationPresetId: number | null
	clefId: number | null
	newClef: ClefApiPostClefPayload | null
	transposition: Transposition
	description: string
}

export function createVariantDraft(variant?: PartVariant): VariantDraft {
	return {
		key: variant ? `variant-${variant.id}` : crypto.randomUUID(),
		notationPresetId: variant?.notationPresetId ?? null,
		clefId: variant?.clefId ?? null,
		newClef: null,
		transposition: variant?.transposition ?? {
			diatonic: 0,
			chromatic: 0,
			octave: 0,
		},
		description: variant?.description ?? '',
	}
}
