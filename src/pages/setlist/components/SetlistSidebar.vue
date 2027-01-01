<template>
	<NcAppSidebar
		v-if="setlistSidebarStore.isOpen && setlist"
		v-model="setlistSidebarStore.isOpen"
		:name="formData.title"
		:forceTabs="false"
		:nameEditable="nameEditable"
		@update:name="
			(event) => {
				formData.title = event
			}
		"
		@submitName="nameEditable = false"
		@dismissEditing="nameEditable = false"
		@close="setlistSidebarStore.closeSidebar()">
		<template #tertiary-actions>
			<NcButton
				v-if="editable"
				variant="tertiary-no-background"
				:size="buttonSize"
				@click="nameEditable = true">
				<template #icon>
					<EditIcon :size="20" />
				</template>
			</NcButton>
		</template>
		<NcAppSidebarTab id="details" :name="t('Details')">
			<template #icon>
				<InfoIcon :size="20" />
			</template>
			<NcFormGroup hideLabel>
				<NcDateTimePickerNative
					id="startDateTime"
					v-model="formData.startDateTime"
					:disabled="!editable"
					:label="t('Start Date & Time')"
					type="datetime-local" />

				<NcTextArea
					id="description"
					v-model="formData.description"
					:disabled="!editable"
					:label="t('Description')"
					:placeholder="t('Enter description')" />

				<NcSelect
					v-model="selectedFolderCollectionVersion"
					:disabled="!editable"
					:options="folderCollectionVersionOptions"
					:inputLabel="t('Folder Collection')"
					:placeholder="t('Select folder collection')"
					:clearable="true"
					label="label"
					trackBy="value" />

				<NcTextField
					v-model="formData.defaultModerationTimeStr"
					:disabled="!editable"
					:label="t('Default Moderation Time (HH:MM:SS)')"
					:placeholder="t('e.g., 0:30 or 1:30:00')"
					@input="restrictToTimeFormat"
					@paste="restrictToTimeFormat" />

				<NcTextField
					v-model="formData.durationStr"
					:disabled="!editable"
					:label="t('Duration (HH:MM)')"
					:placeholder="t('e.g., 90 or 1:30')"
					@input="restrictToTimeFormat"
					@paste="restrictToTimeFormat" />

				<label
					v-if="editable && pdfTemplatesStore.templates.length"
					class="pdf-template-select">
					{{ t('Default PDF template') }}
					<select
						v-model="formData.defaultTemplateId"
						:disabled="!pdfTemplatesStore.isLoaded || isSaving">
						<option :value="null">
							{{ t('Standard template (built-in)') }}
						</option>
						<option
							v-for="template in pdfTemplatesStore.templates"
							:key="template.id"
							:value="template.id">
							{{ template.name }}
						</option>
					</select>
				</label>

				<div class="status-switches">
					<NcCheckboxRadioSwitch
						v-model="formData.isDraft"
						:disabled="!editable"
						type="switch">
						{{ t('Is Draft') }}
					</NcCheckboxRadioSwitch>
					<NcCheckboxRadioSwitch
						v-model="formData.isPublished"
						:disabled="!editable"
						type="switch">
						{{ t('Is Published') }}
					</NcCheckboxRadioSwitch>
				</div>

				<div v-if="editable" class="save-icon-container">
					<NcSavingIndicatorIcon
						:name="isSaving ? t('Saving…') : t('Saved')"
						:saving="isSaving"
						:error="isSavingError" />
				</div>
			</NcFormGroup>
		</NcAppSidebarTab>
	</NcAppSidebar>
</template>

<script setup lang="ts">
import type { Setlist } from '@/api/generated/openapi/data-contracts'

import { showError } from '@nextcloud/dialogs'
import debounce from 'lodash.debounce'
import { computed, nextTick, onUnmounted, ref, watch } from 'vue'
import NcAppSidebar from '@nextcloud/vue/components/NcAppSidebar'
import NcAppSidebarTab from '@nextcloud/vue/components/NcAppSidebarTab'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcDateTimePickerNative from '@nextcloud/vue/components/NcDateTimePickerNative'
import NcFormGroup from '@nextcloud/vue/components/NcFormGroup'
import NcSavingIndicatorIcon from '@nextcloud/vue/components/NcSavingIndicatorIcon'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextArea from '@nextcloud/vue/components/NcTextArea'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import { apiClients } from '@/api/client.ts'
import { useBreakpoints } from '@/composables/useBreakpoints.ts'
import { formatDateStr } from '@/composables/useDateFormatting.ts'
import { EditIcon, InfoIcon } from '@/icons/vue-material'
import { useFolderCollectionsStore } from '@/stores/folderCollectionsStore'
import { usePdfTemplatesStore } from '@/stores/pdfTemplatesStore'
import { useSetlistSidebarStore } from '@/stores/setlistSidebarStore'
import { useSetlistsStore } from '@/stores/setlistsStore'
import { tryShowError } from '@/utils/errorHandling'
import { t } from '@/utils/l10n'
import {
	formatDurationHHMM,
	formatDurationHHMMSS,
	parseDurationHHMM,
	parseDurationHHMMSS,
	restrictToTimeFormat as restrictInputToTimeFormat,
} from '@/utils/timeFormatUtils'

interface Props {
	setlist: Setlist | undefined
	editable: boolean
}

const props = defineProps<Props>()

const setlistSidebarStore = useSetlistSidebarStore()
const setlistsStore = useSetlistsStore()
const folderCollectionsStore = useFolderCollectionsStore()
const pdfTemplatesStore = usePdfTemplatesStore()
const { buttonSize } = useBreakpoints()

const nameEditable = ref(false)
const isSaving = ref(false)
const isSavingError = ref(false)
const isInitializing = ref(false)
let formEditVersion = 0

interface FormData {
	title: string
	startDateTime: Date | null
	description: string | null
	defaultModerationTimeStr: string
	durationStr: string
	defaultTemplateId: number | null
	isDraft: boolean
	isPublished: boolean
	folderCollectionVersionId: number | null
}

const formData = ref<FormData>({
	title: '',
	startDateTime: null,
	description: null,
	defaultModerationTimeStr: '',
	durationStr: '',
	defaultTemplateId: null,
	isDraft: false,
	isPublished: false,
	folderCollectionVersionId: null,
})

type FolderCollectionVersionOption = { label: string; value: number | null }

// Selected version that is no longer the active one of its collection
const inactiveSelectedVersion = ref<{
	id: number
	folderCollectionId: number
	validFrom: string
} | null>(null)

/**
 * Options for the folder collection version select: active versions, plus the
 * currently selected inactive version. Reactive, so it updates once the store loads.
 */
const folderCollectionVersionOptions = computed<FolderCollectionVersionOption[]>(
	() => {
		const options: FolderCollectionVersionOption[] =
			folderCollectionsStore.folderCollectionsSorted
				.filter((collection) => collection.activeVersionId)
				.map((collection) => ({
					label: collection.title,
					value: collection.activeVersionId,
				}))

		const inactive = inactiveSelectedVersion.value
		if (
			inactive
			&& inactive.id === formData.value.folderCollectionVersionId
			&& !options.some((opt) => opt.value === inactive.id)
		) {
			const fc = folderCollectionsStore.getFolderCollectionById(
				inactive.folderCollectionId,
			)
			if (fc) {
				options.push({
					label: `${fc.title} (${formatDateStr(inactive.validFrom)})`,
					value: inactive.id,
				})
			}
		}

		return options
	},
)

const selectedFolderCollectionVersion =
	computed<FolderCollectionVersionOption | null>({
		get: () =>
			folderCollectionVersionOptions.value.find(
				({ value }) => value === formData.value.folderCollectionVersionId,
			) ?? null,
		set: (option) => {
			formData.value.folderCollectionVersionId = option?.value ?? null
		},
	})

/**
 * Load details of the setlist's version if it is not an active version
 *
 * @param selectedID - The currently selected folder collection version ID (if any)
 */
async function loadInactiveSelectedVersion(selectedID: number | null) {
	const isActive = folderCollectionsStore.folderCollectionsSorted.some(
		(c) => c.activeVersionId === selectedID,
	)
	if (!selectedID || isActive) {
		inactiveSelectedVersion.value = null
		return
	}
	const fcv = (
		await apiClients.default.folderCollectionVersionApiGetFolderCollectionVersion(
			selectedID,
		)
	).data.ocs.data
	inactiveSelectedVersion.value = {
		id: selectedID,
		folderCollectionId: fcv.folderCollectionId,
		validFrom: fcv.validFrom,
	}
}

const debouncedSave = debounce(handleSave, 800)
onUnmounted(() => debouncedSave.cancel())

/**
 * Initialize form data from setlist
 */
async function initializeFormData() {
	const setlist = props.setlist
	if (!setlist) {
		return
	}

	const initialEditVersion = formEditVersion
	await folderCollectionsStore.initialize()
	await loadInactiveSelectedVersion(setlist.folderCollectionVersionId)
	if (props.editable) {
		await tryShowError(
			() => pdfTemplatesStore.initialize(),
			t('Failed to load PDF templates'),
		)
	}
	if (props.setlist?.id !== setlist.id) {
		return
	}

	if (formEditVersion !== initialEditVersion) {
		// Keep unsaved user edits made while loading
		return
	}

	isInitializing.value = true

	formData.value = {
		title: setlist.title,
		startDateTime: setlist.startDateTime
			? new Date(setlist.startDateTime)
			: null,
		description: setlist.description,
		defaultModerationTimeStr:
			setlist.defaultModerationDuration !== null
				? formatDurationHHMMSS(setlist.defaultModerationDuration)
				: '',
		durationStr:
			setlist.duration !== null ? formatDurationHHMM(setlist.duration) : '',
		defaultTemplateId: setlist.defaultTemplateId,
		isDraft: setlist.isDraft,
		isPublished: setlist.isPublished,
		folderCollectionVersionId: setlist.folderCollectionVersionId,
	}

	await nextTick()
	isInitializing.value = false
}

watch(
	() => pdfTemplatesStore.templates.map((template) => template.id),
	(ids, previousIds) => {
		const selectedId = formData.value.defaultTemplateId
		if (
			selectedId !== null
			&& previousIds.includes(selectedId)
			&& !ids.includes(selectedId)
		) {
			formData.value.defaultTemplateId = null
		}
	},
)

watch(
	() => props.setlist?.id,
	async (newId, oldId) => {
		if (newId !== oldId) {
			debouncedSave.cancel()
			await initializeFormData()
		}
	},
	{ immediate: true },
)

/**
 * Watch all form fields and auto-save with debounce
 */
watch(
	formData,
	() => {
		if (isInitializing.value) {
			return
		}
		formEditVersion++
		debouncedSave()
	},
	{ deep: true },
)

/**
 * Restrict input to time format characters
 *
 * @param event - The input or paste event
 */
function restrictToTimeFormat(event: Event) {
	restrictInputToTimeFormat(event)
}

/**
 * Validate and save the setlist
 */
async function handleSave() {
	const setlist = props.setlist
	if (!setlist || !props.editable) {
		return
	}

	if (isSaving.value) {
		debouncedSave()
		return
	}

	// Validate and parse times
	let defaultModerationDuration: number | null = null
	let duration: number | null = null

	try {
		if (formData.value.defaultModerationTimeStr.trim()) {
			defaultModerationDuration = parseDurationHHMMSS(
				formData.value.defaultModerationTimeStr,
			)
		}
	} catch {
		showError(t('Invalid default moderation time format. Use (HH:)MM:SS'))
		return
	}

	try {
		if (formData.value.durationStr.trim()) {
			duration = parseDurationHHMM(formData.value.durationStr)
		}
	} catch {
		showError(t('Invalid duration format. Use (HH:)MM'))
		return
	}

	isSaving.value = true

	await tryShowError(
		async () => {
			await setlistsStore.updateSetlist(setlist.id, {
				title: formData.value.title.trim(),
				startDateTime: formData.value.startDateTime?.toISOString() ?? null,
				description: formData.value.description,
				defaultModerationDuration,
				duration,
				folderCollectionVersionId: formData.value.folderCollectionVersionId,
				isDraft: formData.value.isDraft,
				isPublished: formData.value.isPublished,
				defaultTemplateId: formData.value.defaultTemplateId,
			})
			isSavingError.value = false

			formData.value.defaultModerationTimeStr =
				defaultModerationDuration !== null
					? formatDurationHHMMSS(defaultModerationDuration)
					: ''
			formData.value.durationStr =
				duration !== null ? formatDurationHHMM(duration) : ''
		},
		t('Failed to update setlist: '),
		() => {
			isSaving.value = false
			isSavingError.value = true
		},
	)

	isSaving.value = false
}
</script>

<style lang="scss" scoped>
.pdf-template-select {
	display: flex;
	flex-direction: column;
	gap: 4px;
}

.status-switches {
	display: flex;
	flex-direction: column;
	gap: 8px;
}

.save-icon-container {
	display: flex;
	justify-content: flex-end;
	margin-top: 16px;
	padding-top: 16px;
	border-top: 1px solid var(--color-border);
}
</style>
