import { loadState } from '@nextcloud/initial-state'
import { t } from '@/utils/l10n'

export const configurableScoreFields = [
	{ key: 'titlesShort', label: t('Short Titles') },
	{ key: 'composer', label: t('Composer') },
	{ key: 'arranger', label: t('Arranger') },
	{ key: 'publisher', label: t('Publisher') },
	{ key: 'year', label: t('Year') },
	{ key: 'difficulty', label: t('Difficulty') },
	{ key: 'duration', label: t('Duration') },
	{ key: 'medleyContents', label: t('Medley Contents') },
	{ key: 'gemaIds', label: t('GEMA IDs') },
	{ key: 'defects', label: t('Defects') },
	{ key: 'digitalStatus', label: t('Digital Status') },
	{ key: 'physicalCopiesStatus', label: t('Physical Copies') },
	{ key: 'tags', label: t('Tags') },
] as const

export type ConfigurableScoreField = typeof configurableScoreFields[number]['key']

export type ScoreFieldAvailability = Partial<Record<ConfigurableScoreField, boolean>>

/**
 * Load the instance-wide score field availability settings.
 */
export function loadScoreFieldAvailability(): ScoreFieldAvailability {
	return {
		...loadState<ScoreFieldAvailability>(
			'orchestrascoresmanager',
			'available_score_fields',
			{},
		),
	}
}

/**
 * Check whether a configurable score field is available.
 * Fields without an explicit setting are available by default.
 *
 * @param fields The instance-wide field availability settings
 * @param field The score field to check
 */
export function isScoreFieldAvailable(
	fields: ScoreFieldAvailability,
	field: ConfigurableScoreField,
): boolean {
	return fields[field] !== false
}
