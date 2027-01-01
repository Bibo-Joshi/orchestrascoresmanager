<template>
	<div
		ref="tableContainer"
		class="full-page-table ag-theme-mode"
		:data-ag-theme-mode="themeMode">
		<AgGridVue
			:modules="resolvedModules"
			:rowData="props.data"
			:columnDefs="props.columnDefs"
			:defaultColDef="defaultColDef"
			:gridOptions="gridOptions"
			:style="{ height: '100%', width: '100%' }"
			:theme="nextcloudTheme"
			:localeText="localeText"
			invalidEditValueMode="block"
			@gridReady="onGridReady" />
	</div>
</template>

<script setup lang="ts">
import type { ColDef, GridApi, GridOptions, GridReadyEvent } from 'ag-grid-community'

import { isDarkTheme } from '@nextcloud/vue/functions/isDarkTheme'
import { AllCommunityModule, LocaleModule } from 'ag-grid-community'
import { AgGridVue } from 'ag-grid-vue3'
import { computed, defineEmits, defineExpose, ref, watch } from 'vue'
import { getAgGridLocaleText } from '../utils/agGridLocale.ts'
import { nextcloudTheme } from '../utils/agGridTheme.ts'
import { useBreakpoints } from '@/composables/useBreakpoints'

const props = defineProps<Props>()
const emit = defineEmits([
	'cellValueChanged',
	'cellDoubleClicked',
	'rowDragEnd',
] as const)
const themeMode = ref<string>(isDarkTheme ? 'dark' : 'light')
const { isMobile } = useBreakpoints()

// Get AG Grid locale texts based on Nextcloud language
const localeText = getAgGridLocaleText()

// Define component props with TypeScript interfaces
interface TableData {
	[key: string]: unknown
}

interface Props {
	data: TableData[]
	columnDefs: ColDef[]
	editable: boolean
	modules?: Module[]
	rowDragManaged?: boolean
	context?: Record<string, unknown>
	/**
	 * Search to search for using ag-grids quick filter
	 */
	searchText?: string | undefined
}

// Container ref for dynamic sizing
const tableContainer = ref<HTMLElement>()

// Grid API refs (filled on grid ready)
const gridApi = ref<GridApi | null>(null)

// Grid options for ag-grid configuration
const gridOptions: GridOptions = {
	// Enable features
	animateRows: true,
	ensureDomOrder: true,

	// Context for cell renderers
	context: props.context || {},

	// Row dragging
	rowDragManaged: props.rowDragManaged || false,

	// Disable column moving on mobile
	suppressMovableColumns: isMobile.value,

	// Column Sizing
	autoSizeStrategy: {
		type: 'fitCellContents',
		skipHeader: false,
	},

	// Responsive behavior
	suppressColumnVirtualisation: false,
	suppressRowVirtualisation: false,

	// Performance optimizations
	debounceVerticalScrollbar: true,
	suppressAnimationFrame: false,

	// Cell text selection
	enableCellTextSelection: true,

	// Editing configuration
	suppressClickEdit: false,
	singleClickEdit: false,

	// Emit cell value changes to parent so it can persist via API
	onCellValueChanged: (event) => {
		emit('cellValueChanged', event)
	},

	// Emit cell double-click events to parent for custom handling (e.g., opening dialogs)
	onCellDoubleClicked: (event) => {
		emit('cellDoubleClicked', event)
	},

	// Emit row drag end events to parent
	onRowDragEnd: (event) => {
		emit('rowDragEnd', event)
	},
}

// Default column definition
const defaultColDef: ColDef = {
	resizable: true,
	sortable: true,
	filter: true,
	suppressMovable: false,
	editable: props.editable,
}

// Grid ready handler: store APIs for later actions (like export)
function onGridReady(params: GridReadyEvent) {
	gridApi.value = params.api
}

/**
 * Export columns with a field as CSV.
 * Only exports columns that define a `field` (this excludes the EditButton
 * column).
 *
 * @param fileName - Name of the exported file
 */
async function exportAsCsv(fileName?: string): Promise<void> {
	if (!gridApi.value) {
		throw new Error('Grid API not initialized')
	}
	const columnKeys = (props.columnDefs || [])
		.filter((c) => !!(c as ColDef).field)
		.map((c) => String((c as ColDef).field))

	await gridApi.value.exportDataAsCsv({
		fileName: fileName || 'orchestrascores.csv',
		columnKeys,
	})
}

/**
 * Returns the AG Grid API instance, or null if the grid is not yet initialised.
 */
function getGridApi(): GridApi | null {
	return gridApi.value
}

// Expose export function and grid API to parent components via ref
defineExpose({ exportAsCsv, getGridApi })

// Watch for data changes and update grid
watch(
	() => props.data,
	() => {
		// Grid will automatically update when rowData changes
	},
	{ deep: true },
)

// Watch for column definition changes
watch(
	() => props.columnDefs,
	() => {
		// Grid will automatically update when columnDefs changes
	},
	{ deep: true },
)

// Watch for text search changes
watch(
	() => props.searchText,
	() => {
		gridApi.value?.setGridOption('quickFilterText', props.searchText)
	},
)

const defaultModules: Module[] = [AllCommunityModule, LocaleModule]

const resolvedModules = computed<Module[]>(() => {
	const additionalModules = props.modules ?? []
	return [...defaultModules, ...additionalModules]
})
</script>

<style lang="scss" scoped>
.full-page-table {
	height: 100%;
	width: 100%;
}
</style>
