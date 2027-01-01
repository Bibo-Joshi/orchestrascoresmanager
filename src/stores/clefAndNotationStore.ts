import type {
	Clef,
	ClefApiPatchClefPayload,
	ClefApiPostClefPayload,
	NotationPreset,
	NotationPresetApiPatchNotationPresetPayload,
	NotationPresetApiPostNotationPresetPayload,
} from '@/api/generated/openapi/data-contracts'

import { defineStore } from 'pinia'
import { ref } from 'vue'
import { apiClients } from '@/api/client'

export class ClefRefreshError extends Error {
	constructor(cause: unknown) {
		super('The preset was saved, but its clef could not be loaded.')
		this.cause = cause
	}

	readonly cause: unknown
}

export const useClefAndNotationStore = defineStore('clefAndNotation', () => {
	const clefs = ref<Clef[]>([])
	const notationPresets = ref<NotationPreset[]>([])
	const isLoading = ref(false)
	const isLoaded = ref(false)
	const notationRevision = ref(0)
	let initialization: Promise<void> | undefined
	let revision = 0

	async function initialize(): Promise<void> {
		if (isLoaded.value) {
			return
		}
		if (initialization) {
			return initialization
		}
		isLoading.value = true
		initialization = (async () => {
			let startRevision: number
			do {
				startRevision = revision
				const [clefResponse, presetResponse] = await Promise.all([
					apiClients.default.clefApiGetClefs(),
					apiClients.default.notationPresetApiGetNotationPresets(),
				])
				if (startRevision === revision) {
					clefs.value = clefResponse.data.ocs.data
					notationPresets.value = presetResponse.data.ocs.data
					isLoaded.value = true
				}
			} while (startRevision !== revision)
		})().finally(() => {
			isLoading.value = false
			initialization = undefined
		})
		return initialization
	}

	function upsertClef(clef: Clef): void {
		revision++
		const index = clefs.value.findIndex((item) => item.id === clef.id)
		if (index < 0) {
			clefs.value.push(clef)
		} else {
			clefs.value[index] = clef
		}
	}

	function upsertPreset(preset: NotationPreset): void {
		revision++
		const index = notationPresets.value.findIndex(
			(item) => item.id === preset.id,
		)
		if (index < 0) {
			notationPresets.value.push(preset)
		} else {
			notationPresets.value[index] = preset
		}
	}

	async function ensureClef(id: number): Promise<void> {
		if (clefs.value.some((clef) => clef.id === id)) {
			return
		}
		try {
			const response = await apiClients.default.clefApiGetClef(id)
			upsertClef(response.data.ocs.data)
		} catch (error) {
			isLoaded.value = false
			throw new ClefRefreshError(error)
		}
	}

	async function createClef(payload: ClefApiPostClefPayload): Promise<Clef> {
		await initialize()
		const response = await apiClients.default.clefApiPostClef(payload)
		upsertClef(response.data.ocs.data)
		return response.data.ocs.data
	}

	async function updateClef(
		id: number,
		payload: ClefApiPatchClefPayload,
	): Promise<Clef> {
		await initialize()
		const response = await apiClients.default.clefApiPatchClef(id, payload)
		upsertClef(response.data.ocs.data)
		return response.data.ocs.data
	}

	async function deleteClef(id: number): Promise<void> {
		await initialize()
		await apiClients.default.clefApiDeleteClef(id)
		revision++
		clefs.value = clefs.value.filter((clef) => clef.id !== id)
	}

	async function createNotationPreset(
		payload: NotationPresetApiPostNotationPresetPayload,
	): Promise<NotationPreset> {
		await initialize()
		const response =
			await apiClients.default.notationPresetApiPostNotationPreset(payload)
		const preset = response.data.ocs.data
		upsertPreset(preset)
		await ensureClef(preset.clefId)
		return preset
	}

	async function updateNotationPreset(
		id: number,
		payload: NotationPresetApiPatchNotationPresetPayload,
	): Promise<NotationPreset> {
		await initialize()
		const response =
			await apiClients.default.notationPresetApiPatchNotationPreset(
				id,
				payload,
			)
		const preset = response.data.ocs.data
		upsertPreset(preset)
		notationRevision.value++
		await ensureClef(preset.clefId)
		return preset
	}

	async function deleteNotationPreset(id: number): Promise<void> {
		await initialize()
		await apiClients.default.notationPresetApiDeleteNotationPreset(id)
		revision++
		notationRevision.value++
		notationPresets.value = notationPresets.value.filter(
			(preset) => preset.id !== id,
		)
	}

	return {
		clefs,
		notationPresets,
		isLoading,
		isLoaded,
		notationRevision,
		initialize,
		ensureClef,
		createClef,
		updateClef,
		deleteClef,
		createNotationPreset,
		updateNotationPreset,
		deleteNotationPreset,
	}
})
