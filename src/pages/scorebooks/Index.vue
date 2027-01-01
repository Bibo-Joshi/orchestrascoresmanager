<template>
	<Layout :title="t('Score Books')">
		<template #content>
			<ContentStateWrapper
				:loading="scoreBooksStore.isLoading"
				:isEmpty="scoreBooksStore.scoreBooks.length === 0"
				:emptyText="t('No score books yet')"
				:emptyDescription="t('Create your first score book to organize your scores')">
				<template #emptyIcon>
					<ScoreBookIcon :size="64" />
				</template>
				<ScoreBooksTable
					ref="scoreBooksTableRef"
					:editable="editable" />
			</ContentStateWrapper>
		</template>

		<template #headerActions>
			<HeaderActions>
				<NcActionButton
					v-if="editable"
					closeAfterClick
					@click="showAddDialog = true">
					<template #icon>
						<AddIcon :size="20" />
					</template>
					{{ t('Add') }}
				</NcActionButton>
				<NcActionButton
					closeAfterClick
					@click="exportCsv">
					<template #icon>
						<DownloadIcon :size="20" />
					</template>
					{{ t('Export CSV') }}
				</NcActionButton>
			</HeaderActions>
			<AddScoreBookDialog v-model:open="showAddDialog" />
		</template>

		<template #sidebar>
			<ScoreBookSidebar :editable="editable" />
		</template>
	</Layout>
</template>

<script setup lang="ts">
import type { TableExportRef } from '@/composables/useCsvExport'

import { loadState } from '@nextcloud/initial-state'
import { onMounted, ref } from 'vue'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import AddScoreBookDialog from './components/AddScoreBookDialog.vue'
import ScoreBookSidebar from './components/ScoreBookSidebar.vue'
import ScoreBooksTable from './components/ScoreBooksTable.vue'
import ContentStateWrapper from '@/components/ContentStateWrapper.vue'
import HeaderActions from '@/components/HeaderActions.vue'
import Layout from '@/components/Layout.vue'
import { useCsvExport } from '@/composables/useCsvExport'
import { AddIcon, DownloadIcon, ScoreBookIcon } from '@/icons/vue-material'
import { useScoreBooksStore } from '@/stores/scoreBooksStore'
import { useTagsStore } from '@/stores/tagsStore'
import { t } from '@/utils/l10n'

const scoreBooksStore = useScoreBooksStore()
const tagsStore = useTagsStore()

// Load initial state from the server
const editable = ref<boolean>(!!loadState('orchestrascoresmanager', 'editable'))

// Ref to access ScoreBooksTable and its tableRef
const scoreBooksTableRef = ref<{ tableRef: TableExportRef } | null>(null)

const showAddDialog = ref(false)
const { exportCsv } = useCsvExport(() => scoreBooksTableRef.value?.tableRef ?? null)

// Initialize stores on mount
onMounted(async () => {
	await Promise.all([
		scoreBooksStore.initialize(),
		tagsStore.initialize(),
	])
})
</script>
