import type {
	ConductorsScore,
	ConductorsScoreApiPatchPayload,
	ScoreApiPostScoreConductorsScorePayload,
} from '@/api/generated/openapi/data-contracts'

import { defineStore } from 'pinia'
import { ref } from 'vue'
import { apiClients } from '@/api/client'

export const useConductorsScoresStore = defineStore('conductorsScores', () => {
	const scoresByScore = ref(new Map<number, ConductorsScore[]>())
	const loadedByScore = ref(new Map<number, boolean>())
	const loadingByScore = ref(new Map<number, boolean>())
	const errorByScore = ref(new Map<number, boolean>())
	const requests = new Map<number, Promise<void>>()
	const generations = new Map<number, number>()

	function getScores(scoreId: number): ConductorsScore[] {
		return scoresByScore.value.get(scoreId) ?? []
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

	async function loadForScore(scoreId: number, force = false): Promise<void> {
		if (isLoaded(scoreId) && !force) {
			return
		}
		const existing = requests.get(scoreId)
		if (existing) {
			await existing
			if (!force) {
				return
			}
		}
		const generation = generations.get(scoreId) ?? 0
		loadingByScore.value.set(scoreId, true)
		errorByScore.value.set(scoreId, false)
		const request = Promise.resolve().then(async () => {
			try {
				const response =
					await apiClients.default.scoreApiGetScoreConductorsScores(
						scoreId,
					)
				if ((generations.get(scoreId) ?? 0) === generation) {
					scoresByScore.value.set(scoreId, response.data.ocs.data)
					loadedByScore.value.set(scoreId, true)
				}
			} catch (error) {
				if ((generations.get(scoreId) ?? 0) === generation) {
					errorByScore.value.set(scoreId, true)
					loadedByScore.value.set(scoreId, false)
				}
				throw error
			} finally {
				if (requests.get(scoreId) === request) {
					requests.delete(scoreId)
					loadingByScore.value.set(scoreId, false)
				}
			}
		})
		requests.set(scoreId, request)
		return request
	}

	function applyMutation(
		scoreId: number,
		mutation: (scores: ConductorsScore[]) => ConductorsScore[],
	): void {
		generations.set(scoreId, (generations.get(scoreId) ?? 0) + 1)
		const scores = scoresByScore.value.get(scoreId)
		if (isLoaded(scoreId) && scores) {
			scoresByScore.value.set(scoreId, mutation(scores))
		} else {
			loadedByScore.value.set(scoreId, false)
		}
	}

	async function createScore(
		scoreId: number,
		payload: ScoreApiPostScoreConductorsScorePayload,
	): Promise<ConductorsScore> {
		const response = await apiClients.default.scoreApiPostScoreConductorsScore(
			scoreId,
			payload,
		)
		const created = response.data.ocs.data
		applyMutation(scoreId, (scores) => [...scores, created])
		return created
	}

	async function updateScore(
		id: number,
		payload: ConductorsScoreApiPatchPayload,
	): Promise<ConductorsScore> {
		const response = await apiClients.default.conductorsScoreApiPatch(
			id,
			payload,
		)
		const updated = response.data.ocs.data
		applyMutation(updated.scoreId, (scores) =>
			scores.map((score) => (score.id === id ? updated : score)),
		)
		return updated
	}

	async function deleteScore(id: number): Promise<void> {
		const scoreId = [...scoresByScore.value.entries()].find(([, scores]) =>
			scores.some((score) => score.id === id),
		)?.[0]
		await apiClients.default.conductorsScoreApiDelete(id)
		if (scoreId !== undefined) {
			applyMutation(scoreId, (scores) =>
				scores.filter((score) => score.id !== id),
			)
		}
	}

	function invalidate(scoreId?: number): void {
		const ids =
			scoreId === undefined
				? [
						...loadedByScore.value.keys(),
						...scoresByScore.value.keys(),
						...requests.keys(),
					]
				: [scoreId]
		for (const id of new Set(ids)) {
			generations.set(id, (generations.get(id) ?? 0) + 1)
			scoresByScore.value.delete(id)
			loadedByScore.value.delete(id)
		}
	}

	function evictScore(scoreId: number): void {
		invalidate(scoreId)
		errorByScore.value.delete(scoreId)
		loadingByScore.value.delete(scoreId)
		requests.delete(scoreId)
	}

	return {
		scoresByScore,
		loadedByScore,
		loadingByScore,
		errorByScore,
		getScores,
		isLoaded,
		isLoading,
		hasError,
		loadForScore,
		createScore,
		updateScore,
		deleteScore,
		invalidate,
		evictScore,
	}
})
