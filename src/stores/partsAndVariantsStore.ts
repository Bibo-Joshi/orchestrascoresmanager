import type {
	Part,
	PartApiPostPartVariantPayload,
	PartComposition,
	PartVariant,
	PartVariantApiPatchPartVariantPayload,
	PartWithVariants,
	ScoreApiPostPartPayload,
	ScoreApiPostScorePartWithVariantsPayload,
} from '@/api/generated/openapi/data-contracts'

import { defineStore } from 'pinia'
import { ref } from 'vue'
import { apiClients } from '@/api/client'
import { useClefAndNotationStore } from '@/stores/clefAndNotationStore'

export class PartRefreshError extends Error {
	constructor(cause: unknown) {
		super('The part data was saved, but its clef could not be loaded.')
		this.cause = cause
	}

	readonly cause: unknown
}

export const usePartsAndVariantsStore = defineStore('partsAndVariants', () => {
	const partsByScore = ref(new Map<number, PartWithVariants[]>())
	const loadedByScore = ref(new Map<number, boolean>())
	const loadingByScore = ref(new Map<number, boolean>())
	const errorByScore = ref(new Map<number, boolean>())
	const notationRevisionByScore = ref(new Map<number, number>())
	const clefAndNotationStore = useClefAndNotationStore()
	const requestByScore = new Map<number, Promise<void>>()
	const generationByScore = new Map<number, number>()

	function getParts(scoreId: number): PartWithVariants[] {
		return partsByScore.value.get(scoreId) ?? []
	}

	function isLoaded(scoreId: number): boolean {
		return loadedByScore.value.get(scoreId) ?? false
	}

	function isLoading(scoreId: number): boolean {
		return loadingByScore.value.get(scoreId) ?? false
	}

	function hasError(scoreId: number): boolean {
		return errorByScore.value.get(scoreId) ?? false
	}

	function invalidate(scoreId?: number): void {
		const ids =
			scoreId === undefined
				? [
						...loadedByScore.value.keys(),
						...partsByScore.value.keys(),
						...requestByScore.keys(),
					]
				: [scoreId]
		for (const id of new Set(ids)) {
			generationByScore.set(id, (generationByScore.get(id) ?? 0) + 1)
			loadedByScore.value.delete(id)
			partsByScore.value.delete(id)
			notationRevisionByScore.value.delete(id)
		}
	}

	function evictScore(scoreId: number): void {
		invalidate(scoreId)
		errorByScore.value.delete(scoreId)
		loadingByScore.value.delete(scoreId)
		requestByScore.delete(scoreId)
	}

	async function loadForScore(scoreId: number, force = false): Promise<void> {
		const cachedRevision = notationRevisionByScore.value.get(scoreId)
		if (
			isLoaded(scoreId)
			&& cachedRevision !== clefAndNotationStore.notationRevision
		) {
			invalidate(scoreId)
		}
		if (isLoaded(scoreId) && !force) {
			return
		}
		const pending = requestByScore.get(scoreId)
		if (pending) {
			await pending
			if (!force || isLoading(scoreId)) {
				return
			}
		}
		const generation = generationByScore.get(scoreId) ?? 0
		loadingByScore.value.set(scoreId, true)
		errorByScore.value.set(scoreId, false)
		const request = Promise.resolve().then(async () => {
			try {
				await clefAndNotationStore.initialize()
				const response =
					await apiClients.default.scoreApiGetScorePartsWithVariants(
						scoreId,
					)
				if ((generationByScore.get(scoreId) ?? 0) !== generation) {
					return
				}
				partsByScore.value.set(scoreId, response.data.ocs.data)
				loadedByScore.value.set(scoreId, true)
				notationRevisionByScore.value.set(
					scoreId,
					clefAndNotationStore.notationRevision,
				)
			} catch (error) {
				if ((generationByScore.get(scoreId) ?? 0) === generation) {
					errorByScore.value.set(scoreId, true)
					loadedByScore.value.set(scoreId, false)
				}
				throw error
			} finally {
				if (requestByScore.get(scoreId) === request) {
					requestByScore.delete(scoreId)
					loadingByScore.value.set(scoreId, false)
				}
			}
		})
		requestByScore.set(scoreId, request)
		return request
	}

	function applyMutation(
		scoreId: number,
		mutation: (parts: PartWithVariants[]) => PartWithVariants[],
	): void {
		generationByScore.set(scoreId, (generationByScore.get(scoreId) ?? 0) + 1)
		const existing = partsByScore.value.get(scoreId)
		if (isLoaded(scoreId) && existing) {
			partsByScore.value.set(scoreId, mutation(existing))
			notationRevisionByScore.value.set(
				scoreId,
				clefAndNotationStore.notationRevision,
			)
		} else {
			loadedByScore.value.set(scoreId, false)
		}
	}

	function upsertPart(scoreId: number, part: Part): void {
		applyMutation(scoreId, (parts) => {
			const index = parts.findIndex((item) => item.part.id === part.id)
			if (index < 0) {
				return [...parts, { part, variants: [] }]
			}
			return parts.map((item, itemIndex) =>
				itemIndex === index ? { ...item, part } : item,
			)
		})
	}

	async function ensureVariantClef(variant: PartVariant): Promise<void> {
		await clefAndNotationStore.ensureClef(variant.clefId)
	}

	async function createPart(
		scoreId: number,
		payload: ScoreApiPostPartPayload,
	): Promise<Part> {
		const response = await apiClients.default.scoreApiPostPart(scoreId, payload)
		const part = response.data.ocs.data
		upsertPart(scoreId, part)
		return part
	}

	async function createPartWithVariants(
		scoreId: number,
		payload: ScoreApiPostScorePartWithVariantsPayload,
	): Promise<PartComposition> {
		const response = await apiClients.default.scoreApiPostScorePartWithVariants(
			scoreId,
			payload,
		)
		const composition = response.data.ocs.data
		applyMutation(scoreId, (parts) => [...parts, composition])
		try {
			await Promise.all(composition.variants.map(ensureVariantClef))
		} catch (error) {
			throw new PartRefreshError(error)
		}
		return composition
	}

	async function updatePart(
		id: number,
		payload: { title?: string; description?: string | null },
	): Promise<Part> {
		const response = await apiClients.default.partApiPatchPart(id, payload)
		const part = response.data.ocs.data
		upsertPart(part.scoreId, part)
		return part
	}

	async function deletePart(id: number): Promise<void> {
		const owner = [...partsByScore.value.entries()].find(([, parts]) =>
			parts.some(({ part }) => part.id === id),
		)
		await apiClients.default.partApiDeletePart(id)
		if (owner) {
			const [scoreId] = owner
			applyMutation(scoreId, (parts) =>
				parts.filter(({ part }) => part.id !== id),
			)
		}
	}

	async function createVariant(
		partId: number,
		payload: PartApiPostPartVariantPayload,
	): Promise<PartVariant> {
		const response = await apiClients.default.partApiPostPartVariant(
			partId,
			payload,
		)
		const variant = response.data.ocs.data
		const scoreId = findScoreId(variant.partId)
		if (scoreId !== undefined) {
			applyMutation(scoreId, (parts) =>
				parts.map((item) =>
					item.part.id === variant.partId
						? { ...item, variants: [...item.variants, variant] }
						: item,
				),
			)
		}
		try {
			await ensureVariantClef(variant)
		} catch (error) {
			throw new PartRefreshError(error)
		}
		return variant
	}

	async function updateVariant(
		id: number,
		payload: PartVariantApiPatchPartVariantPayload,
	): Promise<PartVariant> {
		const response = await apiClients.default.partVariantApiPatchPartVariant(
			id,
			payload,
		)
		const variant = response.data.ocs.data
		const scoreId = findScoreId(variant.partId)
		if (scoreId !== undefined) {
			applyMutation(scoreId, (parts) =>
				parts.map((item) =>
					item.part.id === variant.partId
						? {
								...item,
								variants: item.variants.map((entry) =>
									entry.id === id ? variant : entry,
								),
							}
						: item,
				),
			)
		}
		try {
			await ensureVariantClef(variant)
		} catch (error) {
			throw new PartRefreshError(error)
		}
		return variant
	}

	async function deleteVariant(id: number): Promise<void> {
		const owner = [...partsByScore.value.entries()].flatMap(([scoreId, parts]) =>
			parts
				.filter(({ variants }) =>
					variants.some((variant) => variant.id === id),
				)
				.map(({ part }) => ({ scoreId, partId: part.id })),
		)
		await apiClients.default.partVariantApiDeletePartVariant(id)
		for (const { scoreId, partId } of owner) {
			applyMutation(scoreId, (parts) =>
				parts.map((item) =>
					item.part.id === partId
						? {
								...item,
								variants: item.variants.filter(
									(variant) => variant.id !== id,
								),
							}
						: item,
				),
			)
		}
	}

	function findScoreId(partId: number): number | undefined {
		for (const [scoreId, parts] of partsByScore.value) {
			if (parts.some(({ part }) => part.id === partId)) {
				return scoreId
			}
		}
		return undefined
	}

	return {
		partsByScore,
		loadedByScore,
		loadingByScore,
		errorByScore,
		getParts,
		isLoaded,
		isLoading,
		hasError,
		loadForScore,
		invalidate,
		evictScore,
		createPart,
		createPartWithVariants,
		updatePart,
		deletePart,
		createVariant,
		updateVariant,
		deleteVariant,
	}
})
