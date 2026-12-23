import type { ColDef } from 'ag-grid-community'

import { isValidBpm, parseBpmInput } from './bpmUtils.ts'
import { t } from './l10n.ts'

/**
 * Create a column definition for an optional BPM field.
 *
 * @param field The field name
 * @param headerName The column header
 * @param editable Whether editing is supported by this column
 * @return Column definition for AG Grid
 */
export function createBpmColumn(
	field: string,
	headerName: string,
	editable = true,
): ColDef {
	const baseColumn: ColDef = {
		field,
		headerName,
		cellDataType: 'number',
		type: 'numericColumn',
		filter: 'agNumberColumnFilter',
		width: 90,
		minWidth: 80,
		valueFormatter: (params) => {
			return isValidBpm(params.value)
				? String(params.value)
				: ''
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
		cellEditor: 'agTextCellEditor',
		cellEditorParams: {
			useFormatter: true,
			getValidationErrors: (params: {
				value: unknown
				internalErrors: string[] | null
			}) => {
				const errors = [...(params.internalErrors ?? [])]

				if (params.value !== null
					&& params.value !== undefined
					&& !isValidBpm(params.value)) {
					errors.push(t('BPM must be an integer between 40 and 280'))
				}

				return errors.length > 0 ? errors : null
			},
		},
		valueParser: (params) => {
			const result = parseBpmInput(params.newValue)

			return result.valid ? result.value : NaN
		},
		valueSetter: (params) => {
			const value = params.newValue

			if (!params.data) {
				return false
			}

			if (value !== null && !isValidBpm(value)) {
				return false
			}

			if (params.data[field] === value) {
				return false
			}

			params.data[field] = value

			return true
		},
	}
}
