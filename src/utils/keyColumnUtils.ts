import type { ColDef } from 'ag-grid-community'

import { getLanguage } from '@nextcloud/l10n'
import { markRaw } from 'vue'
import KeyCellEditor from '@/components/KeyCellEditor.vue'
import KeyColumnFilter from '@/components/KeyColumnFilter.vue'
import {
	compareMusicalKeys,
	formatMusicalKey,
	getMusicalKeyNotation,
	getMusicalKeySearchText,
	isMusicalKey,
	musicalKeysEqual,
} from '@/utils/musicalKeyUtils'

/**
 * Create a column definition for an optional musical key field.
 *
 * @param field The field name
 * @param headerName The column header
 * @param editable Whether editing is supported by this column
 * @return Column definition for AG Grid
 */
export function createKeyColumn(
	field: string,
	headerName: string,
	editable = true,
): ColDef {
	const notation = getMusicalKeyNotation(getLanguage())

	const baseColumn: ColDef = {
		field,
		headerName,
		cellDataType: 'object',
		width: 110,
		minWidth: 90,
		comparator: compareMusicalKeys,
		filter: markRaw(KeyColumnFilter),
		getQuickFilterText: (params) => getMusicalKeySearchText(params.value),
		valueFormatter: (params) => {
			return isMusicalKey(params.value)
				? formatMusicalKey(params.value, notation, 'compact')
				: ''
		},
		equals: (first, second) => {
			if (first === second) {
				return true
			}

			if (!isMusicalKey(first) || !isMusicalKey(second)) {
				return false
			}

			return musicalKeysEqual(first, second)
		},
	}

	if (!editable) {
		return {
			...baseColumn,
			editable: false,
		}
	}

	return {
		...baseColumn,
		cellEditor: markRaw(KeyCellEditor),
		cellEditorPopup: true,
		cellEditorPopupPosition: 'under',
		valueSetter: (params) => {
			const value = params.newValue

			if (!params.data) {
				return false
			}

			if (value !== null && !isMusicalKey(value)) {
				return false
			}

			const current = params.data[field]

			if (current === value) {
				return false
			}

			if (isMusicalKey(current)
				&& isMusicalKey(value)
				&& musicalKeysEqual(current, value)) {
				return false
			}

			params.data[field] = value === null
				? null
				: { ...value }

			return true
		},
	}
}
