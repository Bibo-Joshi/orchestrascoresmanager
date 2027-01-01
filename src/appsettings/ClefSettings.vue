<template>
	<div class="clef-settings">
		<NcNoteCard type="info">
			{{ linkedClefsNotice }}
		</NcNoteCard>
		<ContentStateWrapper
			:loading="store.isLoading"
			:error="!store.isLoaded && !store.isLoading"
			:isEmpty="store.clefs.length === 0"
			:loadingText="t('Loading clefs…')"
			:errorText="t('Could not load clefs and notation presets.')"
			:emptyText="t('No clefs have been created yet.')">
			<ul>
				<NcListItem
					v-for="clef in store.clefs"
					:key="clef.id"
					:name="clef.title || formatClef(clef)"
					forceDisplayActions>
					<template #icon>
						<ClefPreview :clef="clef" compact />
					</template>
					<template v-if="clef.title" #subname>
						{{ formatClef(clef) }}
					</template>
					<template #actions>
						<NcActionButton :disabled="saving" @click="edit(clef)">
							<template #icon> <EditIcon :size="20" /> </template
							>{{ t('Edit') }}
						</NcActionButton>
						<NcActionButton
							v-if="
								!store.notationPresets.some(
									(preset) => preset.clefId === clef.id,
								)
							"
							:disabled="saving"
							@click="remove(clef)">
							<template #icon> <DeleteIcon :size="20" /> </template
							>{{ t('Delete') }}
						</NcActionButton>
					</template>
				</NcListItem>
			</ul>
		</ContentStateWrapper>
		<NcButton v-if="!store.isLoaded && !store.isLoading" @click="load">
			{{ t('Retry') }}
		</NcButton>
		<NcButton
			:disabled="store.isLoading || !store.isLoaded || saving"
			@click="edit(null)">
			<template #icon> <AddIcon :size="20" /> </template>{{ t('Add clef') }}
		</NcButton>
		<ClefEditor
			v-model:open="editorOpen"
			:clef="selected"
			:saving="saving"
			@save="save" />
	</div>
</template>

<script setup lang="ts">
import type {
	Clef,
	ClefApiPostClefPayload,
} from '@/api/generated/openapi/data-contracts'

import { spawnDialog } from '@nextcloud/vue/functions/dialog'
import { computed, onMounted, ref } from 'vue'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcListItem from '@nextcloud/vue/components/NcListItem'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import ClefEditor from '@/appsettings/ClefEditor.vue'
import ClefPreview from '@/components/ClefPreview.vue'
import ConfirmationDialog from '@/components/ConfirmationDialog.vue'
import ContentStateWrapper from '@/components/ContentStateWrapper.vue'
import { AddIcon, DeleteIcon, EditIcon } from '@/icons/vue-material'
import { useClefAndNotationStore } from '@/stores/clefAndNotationStore'
import { formatClef } from '@/utils/clefRendering'
import { tryShowError } from '@/utils/errorHandling'
import { t } from '@/utils/l10n'

const linkedClefsNotice = computed(() =>
	t('Clefs linked to notation presets or part variants cannot be deleted.'),
)
const store = useClefAndNotationStore()
const saving = ref(false)
const editorOpen = ref(false)
const selected = ref<Clef | null>(null)

async function load(): Promise<void> {
	await tryShowError(
		() => store.initialize(),
		t('Could not load clefs and notation presets.'),
	)
}
onMounted(load)

function edit(clef: Clef | null): void {
	selected.value = clef
	editorOpen.value = true
}

async function save(payload: ClefApiPostClefPayload): Promise<void> {
	saving.value = true
	try {
		await tryShowError(async () => {
			if (selected.value) {
				await store.updateClef(selected.value.id, payload)
			} else {
				await store.createClef(payload)
			}
			editorOpen.value = false
		}, t('Could not save clef.'))
	} finally {
		saving.value = false
	}
}

async function remove(clef: Clef): Promise<void> {
	saving.value = true
	try {
		const confirmed = await spawnDialog(ConfirmationDialog, {
			title: t('Delete clef'),
			// prettier-ignore
			message: t('Delete clef "{name}"?', { name: clef.title || formatClef(clef) }),
			countdown: null,
		})
		if (confirmed) {
			await tryShowError(
				() => store.deleteClef(clef.id),
				t('Could not delete clef.'),
			)
		}
	} finally {
		saving.value = false
	}
}
</script>

<style scoped>
.clef-settings {
	display: flex;
	flex-direction: column;
	gap: 12px;
}
</style>
