import assert from 'node:assert/strict'
import test from 'node:test'
import { build } from 'esbuild'

const result = await build({
	stdin: {
		contents: `
			export * from './src/utils/musicalTerms.ts'
			export * from './src/utils/clefRendering.ts'
			export * from './src/stores/clefAndNotationStore.ts'
			export { createPinia, setActivePinia } from 'pinia'
		`,
		resolveDir: process.cwd(),
		loader: 'ts',
	},
	bundle: true,
	write: false,
	platform: 'node',
	format: 'esm',
	plugins: [{
		name: 'mock-project-imports',
		setup(builder) {
			builder.onResolve({ filter: /^@\/utils\/l10n$/ }, () => ({ path: 'l10n', namespace: 'mock' }))
			builder.onResolve({ filter: /^@\/api\/client$/ }, () => ({ path: 'api', namespace: 'mock' }))
			builder.onLoad({ filter: /.*/, namespace: 'mock' }, (args) => ({
				contents: args.path === 'api'
					? 'export const apiClients = globalThis.__notationTestApi'
					: 'export const t = (text) => text; export const n = (one, many, count) => count === 1 ? one : many',
				loader: 'js',
			}))
		},
	}],
})

const notationApi = { default: {} }
globalThis.__notationTestApi = notationApi
const notation = await import(`data:text/javascript;base64,${Buffer.from(result.outputFiles[0].text).toString('base64')}`)

test('clef preview falls back for unsupported line and octave combinations', () => {
	assert.deepEqual(notation.getClefRendering({ sign: 'G', line: 2, octave: 1 }), { type: 'treble', annotation: '8va' })
	assert.deepEqual(notation.getClefRendering({ sign: 'C', line: 3, octave: 0 }), { type: 'alto' })
	assert.equal(notation.getClefRendering({ sign: 'C', line: 3, octave: 1 }), undefined)
	assert.equal(notation.getClefRendering({ sign: 'F', line: 1, octave: 0 }), undefined)
	assert.equal(notation.getClefRendering({ sign: 'TAB', line: null, octave: 1 }), undefined)
})

test('all supported spellings round-trip and cover each piano key', () => {
	const options = notation.spellings()
	assert.equal(options.length, 21)
	assert.equal(new Set(options.map((item) => notation.pitchClass(item.chromatic))).size, 12)
	for (const item of options) {
		assert.equal(notation.findSpelling({ ...item, octave: 0 }).label, item.label)
	}
	assert.deepEqual(notation.findSpelling({ diatonic: -1, chromatic: -2, octave: 0 }), {
		label: 'B♭', diatonic: -1, chromatic: -2,
	})
	assert.equal(notation.formatTransposition({ diatonic: 0, chromatic: 0, octave: 1 }), 'C 8va')
	assert.equal(notation.findSpelling({ diatonic: 23, chromatic: 42, octave: 4 }), undefined)
})

test('store deduplicates loads and synchronizes reused and nested clefs', async () => {
	let loads = 0
	const clef = { id: 2, sign: 'G', line: 2, octave: 0, title: null }
	const createdClef = { ...clef, id: 3 }
	const preset = { id: 4, title: 'Test', description: null, clefId: 3, transposition: { diatonic: 0, chromatic: 0, octave: 0 } }
	const response = (data) => Promise.resolve({ data: { ocs: { data } } })
	globalThis.__notationTestApi = { default: {
		clefApiGetClefs: () => { loads++; return response([clef]) },
		notationPresetApiGetNotationPresets: () => response([]),
		clefApiPostClef: () => response(clef),
		notationPresetApiPostNotationPreset: () => response(preset),
		clefApiGetClef: () => response(createdClef),
	} }
	// The bundled client captures the object reference when the module loads.
	Object.assign(notationApi, globalThis.__notationTestApi)
	notation.setActivePinia(notation.createPinia())
	const store = notation.useClefAndNotationStore()
	await Promise.all([store.initialize(), store.initialize()])
	assert.equal(loads, 1)
	await store.createClef({ sign: 'G', line: 2 })
	assert.equal(store.clefs.length, 1)
	await store.createNotationPreset({ clef: { sign: 'G', line: 2 }, transposition: preset.transposition, title: preset.title })
	assert.deepEqual(store.clefs.map((item) => item.id), [2, 3])
	assert.equal(store.notationPresets[0].id, 4)
})

test('store preserves a saved preset when its new clef cannot be fetched', async () => {
	const preset = { id: 8, title: 'Test', description: null, clefId: 9, transposition: { diatonic: 0, chromatic: 0, octave: 0 } }
	const response = (data) => Promise.resolve({ data: { ocs: { data } } })
	notationApi.default = {
		clefApiGetClefs: () => response([]),
		notationPresetApiGetNotationPresets: () => response([]),
		notationPresetApiPostNotationPreset: () => response(preset),
		clefApiGetClef: () => Promise.reject(new Error('Network error')),
	}
	notation.setActivePinia(notation.createPinia())
	const store = notation.useClefAndNotationStore()
	await assert.rejects(store.createNotationPreset({ clef: { sign: 'G', line: 2 }, transposition: preset.transposition, title: preset.title }), notation.ClefRefreshError)
	assert.equal(store.notationPresets[0].id, 8)
	assert.equal(store.isLoaded, false)
})

test('a concurrent mutation cannot be overwritten by an older list response', async () => {
	const clef = { id: 3, sign: 'G', line: 2, octave: 0, title: null }
	const response = (data) => Promise.resolve({ data: { ocs: { data } } })
	let finishCreate
	let finishReload
	let calls = 0
	notationApi.default = {
		clefApiGetClefs: () => {
			calls++
			if (calls === 2) return new Promise((resolve) => { finishReload = resolve })
			return response(calls === 1 ? [] : [clef])
		},
		notationPresetApiGetNotationPresets: () => response([]),
		clefApiPostClef: () => new Promise((resolve) => { finishCreate = resolve }),
	}
	notation.setActivePinia(notation.createPinia())
	const store = notation.useClefAndNotationStore()
	await store.initialize()
	const creating = store.createClef({ sign: 'G', line: 2 })
	await Promise.resolve()
	store.isLoaded = false
	const reloading = store.initialize()
	finishCreate({ data: { ocs: { data: clef } } })
	await creating
	finishReload({ data: { ocs: { data: [] } } })
	await reloading
	assert.equal(calls, 3)
	assert.deepEqual(store.clefs.map((item) => item.id), [3])
})
