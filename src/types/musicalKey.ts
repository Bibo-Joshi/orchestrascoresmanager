import type { Score } from '@/api/generated/openapi/data-contracts'

export type MusicalKey = NonNullable<Score['key']>

export type MusicalKeyMode = MusicalKey['mode']
