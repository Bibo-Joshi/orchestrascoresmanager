import assert from 'node:assert/strict'
import { registerHooks } from 'node:module'
import { test } from 'node:test'

const hooks = registerHooks({
	resolve(specifier, context, nextResolve) {
		if (specifier === '@nextcloud/l10n') {
			return {
				url: 'data:text/javascript,export const getLanguage = () => "de"; export const t = (app, text) => text; export const n = (app, singular, plural, count) => count === 1 ? singular : plural',
				shortCircuit: true,
			}
		}

		if (specifier.startsWith('@/')) {
			const path = new URL(
				`../../src/${specifier.slice(2)}.ts`,
				import.meta.url,
			)

			return nextResolve(path.href, context)
		}

		return nextResolve(specifier, context)
	},
})

const { prepareEntries, computeSummary } = await import('../../src/utils/pdfexport/data.ts')
const { MUSICAL_KEYS } = await import('../../src/utils/musicalKeyUtils.ts')
const { formatDurationHHMM } = await import('../../src/utils/timeFormatUtils.ts')
const { buildSetlistShareModel } = await import('../../src/pages/setlist/utils/setlistShareModel.ts')

hooks.deregister()

function makeData(scores, entries, columnIds = ['title', 'bpm', 'key']) {
	return {
		setlist: {
			id: 1,
			title: 'Test Concert',
			startDateTime: null,
			defaultModerationDuration: 0,
			folderCollectionVersionId: null,
			isDraft: false,
		},
		entries,
		getScoreById: (id) => scores.find((score) => score.id === id),
		getScoreBookById: (id) => id === 10
			? { id: 10, title: 'Test ScoreBook' }
			: undefined,
		fcvScoresMap: new Map(),
		fcvScoreBookIndicesMap: new Map(),
		folderCollection: null,
		columnConfigs: columnIds.map((id) => ({ id, label: id })),
	}
}

function scoreEntry(id, moderationDuration = null) {
	return {
		id,
		scoreId: id,
		breakDuration: null,
		moderationDuration,
		comment: null,
	}
}

function keyCells(key, notation = 'de') {
	const data = makeData(
		[{ id: 1, title: 'Test', key }],
		[scoreEntry(1)],
		['key'],
	)

	return prepareEntries(data, notation).rows[0].cells
}

const referenceScores = [
	{ id: 1, title: 'Slow Ballad', duration: 270, bpm: 40, key: { fifth: -3, mode: 'major' } },
	{ id: 2, title: 'Medium Swing', duration: 225, bpm: 134, key: { fifth: -2, mode: 'major' } },
	{ id: 3, title: 'Fast Bebop', duration: 150, bpm: 280, key: { fifth: 6, mode: 'major' } },
	{ id: 4, title: 'Latin Groove', duration: 300, bpm: 132, key: { fifth: 8, mode: 'minor' } },
	{ id: 5, title: 'Minor Blues', duration: 255, bpm: 96, key: { fifth: -4, mode: 'minor' } },
	{ id: 6, title: 'Unknown Metadata', duration: 180, bpm: null, key: null },
]

const referenceEntries = [
	scoreEntry(1, 180),
	scoreEntry(2),
	scoreEntry(3),
	{
		id: 7,
		scoreId: null,
		breakDuration: 900,
		moderationDuration: null,
		comment: null,
	},
	scoreEntry(4),
	scoreEntry(5),
	scoreEntry(6),
]

test('German PDF cells match all reference scores', () => {
	const data = makeData(referenceScores, referenceEntries)
	const result = prepareEntries(data)

	assert.deepEqual(result.rows.map((row) => row.cells), [
		['Slow Ballad', '40', 'Es'],
		['Medium Swing', '134', 'B'],
		['Fast Bebop', '280', 'Fis'],
		['Break', '', ''],
		['Latin Groove', '132', 'eis-Moll'],
		['Minor Blues', '96', 'f-Moll'],
		['Unknown Metadata', '', ''],
	])
})

test('International PDF notation uses ASCII accidentals', () => {
	const data = makeData(referenceScores, referenceEntries, ['key'])
	const result = prepareEntries(data, 'en')

	assert.deepEqual(result.rows.map((row) => row.cells[0]), [
		'Eb',
		'Bb',
		'F#',
		'',
		'E#m',
		'Fm',
		'',
	])
})

test('All 241 supported BPM values are formatted as integers', () => {
	const scores = Array.from({ length: 241 }, (_, i) => ({
		id: i + 1,
		bpm: i + 40,
	}))

	const entries = scores.map((score) => scoreEntry(score.id))
	const data = makeData(scores, entries, ['bpm'])

	assert.deepEqual(
		prepareEntries(data).rows.map((row) => row.cells[0]),
		scores.map((score) => String(score.bpm)),
	)
})

test('All 32 keys have distinct German and international PDF names', () => {
	for (const notation of ['de', 'en']) {
		const names = MUSICAL_KEYS.map((key) => keyCells(key, notation)[0])

		assert.equal(new Set(names).size, 32)

		for (const name of names) {
			assert.notEqual(name, '')
			assert.ok(!name.includes('[object Object]'))
			assert.ok(!/[♯♭]/.test(name))
		}
	}
})

test('Enharmonic spellings are preserved in PDF cells', () => {
	assert.deepEqual(keyCells({ fifth: 6, mode: 'major' }), ['Fis'])
	assert.deepEqual(keyCells({ fifth: -6, mode: 'major' }), ['Ges'])
	assert.deepEqual(keyCells({ fifth: 6, mode: 'major' }, 'en'), ['F#'])
	assert.deepEqual(keyCells({ fifth: -6, mode: 'major' }, 'en'), ['Gb'])
	assert.deepEqual(keyCells({ fifth: 8, mode: 'minor' }, 'en'), ['E#m'])
})

test('Missing and invalid score metadata produce empty PDF cells', () => {
	const invalidBpm = [null, undefined, 39, 281, 132.5, '132', NaN]
	const invalidKeys = [
		null,
		undefined,
		{},
		'C',
		{ fifth: 9, mode: 'major' },
		{ fifth: 0, mode: 'dorian' },
	]

	for (const bpm of invalidBpm) {
		const data = makeData(
			[{ id: 1, bpm }],
			[scoreEntry(1)],
			['bpm'],
		)

		assert.deepEqual(prepareEntries(data).rows[0].cells, [''])
	}

	for (const key of invalidKeys) {
		assert.deepEqual(keyCells(key), [''])
	}
})

test('Breaks and unresolved score references have empty metadata cells', () => {
	const data = makeData(
		[],
		[referenceEntries[3], scoreEntry(99)],
		['bpm', 'key'],
	)

	const result = prepareEntries(data)

	assert.deepEqual(result.rows.map((row) => row.cells), [
		['', ''],
		['', ''],
	])

	assert.equal(result.rows[0].isBreak, true)
	assert.equal(result.rows[1].isBreak, false)
})

test('Explicit PDF column selection preserves the selected order', () => {
	const data = makeData(
		referenceScores,
		[scoreEntry(3)],
		['key', 'title', 'bpm'],
	)

	const result = prepareEntries(data)

	assert.deepEqual(result.columns.map((column) => column.id), [
		'key',
		'title',
		'bpm',
	])

	assert.deepEqual(result.rows[0].cells, ['Fis', 'Fast Bebop', '280'])
})

test('Existing default PDF columns remain unchanged', () => {
	const data = makeData(referenceScores, referenceEntries)
	delete data.columnConfigs

	assert.deepEqual(
		prepareEntries(data).columns.map((column) => column.id),
		['startTime', 'duration', 'title', 'bookName', 'bookIndex', 'comment'],
	)

	data.setlist.folderCollectionVersionId = 1
	data.folderCollection = { collectionType: 'indexed' }

	assert.deepEqual(
		prepareEntries(data).columns.map((column) => column.id),
		['startTime', 'duration', 'fcvIndex', 'title', 'comment'],
	)
})

test('Playtime, moderation, breaks and cumulative time remain unchanged', () => {
	const data = makeData(
		referenceScores,
		referenceEntries,
		['startTime', 'endTime', 'bpm', 'key'],
	)

	assert.deepEqual(
		computeSummary(data.setlist, data.entries, data.getScoreById),
		{
			playTimeSecs: 1380,
			moderationAndBreakTimeSecs: 1080,
			totalDurationSecs: 2460,
		},
	)

	const result = prepareEntries(data)

	assert.equal(result.rows[0].cells[0], formatDurationHHMM(0))
	assert.equal(result.rows[0].cells[1], formatDurationHHMM(450))
	assert.equal(result.rows[3].cells[0], formatDurationHHMM(825))
	assert.equal(result.rows[3].cells[1], formatDurationHHMM(1725))
	assert.equal(result.rows.at(-1).cells[1], formatDurationHHMM(2460))
})

test('Existing score book, difficulty, GEMA and tag data remain unchanged', () => {
	const score = {
		...referenceScores[0],
		scoreBook: { id: 10, index: 2 },
		difficulty: 3,
		gemaIds: ['12345', '67890'],
		tags: [' Swing ', 'VOCAL'],
	}

	const data = makeData(
		[score],
		[scoreEntry(1)],
		['bookName', 'bookIndex', 'difficulty', 'gemaIds', 'bpm', 'key'],
	)

	const result = prepareEntries(data)

	assert.deepEqual(result.rows[0].cells, [
		'Test ScoreBook',
		'2',
		'3',
		'12345, 67890',
		'40',
		'Es',
	])

	assert.deepEqual(result.rows[0].facts.tags, ['swing', 'vocal'])
})

test('PDF metadata formatting does not mutate source data', () => {
	const scores = structuredClone(referenceScores)
	const entries = structuredClone(referenceEntries)
	const snapshot = structuredClone({ scores, entries })

	const data = makeData(scores, entries)

	prepareEntries(data, 'de')
	prepareEntries(data, 'en')

	assert.deepEqual({ scores, entries }, snapshot)
})

test('Setlist sharing does not automatically include new PDF columns', () => {
	const data = makeData(referenceScores, referenceEntries)

	const share = buildSetlistShareModel({
		...data,
		url: 'https://example.invalid/setlist/1',
		sharedAt: new Date('2026-12-22T12:00:00Z'),
	})

	assert.deepEqual(share.columns.map((column) => column.id), ['title'])
	assert.equal(share.rows.length, referenceEntries.length)
	assert.deepEqual(share.rows[0], ['Slow Ballad'])
})
