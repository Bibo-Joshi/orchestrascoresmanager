<template>
	<NcSettingsSection :name="t('Group Permissions')">
		<div class="group_selection">
			<p class="admin-settings__description">
				{{ t('Select the groups that are allowed to edit the orchestra scores table.') }}
			</p>

			<NcSettingsSelectGroup
				:label="t('Allowed Groups')"
				:modelValue="allowedGroups"
				:placeholder="t('Select groups…')"
				:multiple="true"
				:loading="loading"
				:disabled="settingsLocked"
				@update:modelValue="onGroupsChanged" />
		</div>
	</NcSettingsSection>

	<NcSettingsSection :name="t('Available Score Fields')">
		<p class="admin-settings__description">
			{{ t('Select the score metadata fields available in this instance. Disabling fields does not delete any stored data.') }}
		</p>

		<NcFormBox>
			<NcFormBoxSwitch
				v-for="field in configurableScoreFields"
				:key="field.key"
				:label="field.label"
				:modelValue="isScoreFieldAvailable(availableScoreFields, field.key)"
				:disabled="settingsLocked"
				@update:modelValue="onFieldChanged(field.key, $event)" />
		</NcFormBox>

		<div class="save-icon-container" role="status">
			<span>{{ fieldSaveStatus }}</span>
			<NcSavingIndicatorIcon
				v-if="savingFields || !hasUnsavedFields || savingFieldsError"
				:saving="savingFields"
				:error="savingFieldsError" />
		</div>
	</NcSettingsSection>
</template>

<script setup lang="ts">
import type { ConfigurableScoreField } from '@/utils/scoreFieldAvailability'

import { showSuccess } from '@nextcloud/dialogs'
import { loadState } from '@nextcloud/initial-state'
import { confirmPassword, isPasswordConfirmationRequired, PwdConfirmationMode } from '@nextcloud/password-confirmation'
import debounce from 'lodash.debounce'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import NcFormBox from '@nextcloud/vue/components/NcFormBox'
import NcFormBoxSwitch from '@nextcloud/vue/components/NcFormBoxSwitch'
import NcSavingIndicatorIcon from '@nextcloud/vue/components/NcSavingIndicatorIcon'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'
import NcSettingsSelectGroup from '@nextcloud/vue/components/NcSettingsSelectGroup'
import { apiClients } from '@/api/client'
import { tryShowError } from '@/utils/errorHandling'
import { t } from '@/utils/l10n'
import {
	configurableScoreFields,
	isScoreFieldAvailable,
	loadScoreFieldAvailability,
} from '@/utils/scoreFieldAvailability'

const allowedGroups = ref<string[]>(loadState('orchestrascoresmanager', 'allowed_groups'))
const loading = ref(false)

const availableScoreFields = ref(loadScoreFieldAvailability())
const savedScoreFields = ref({ ...availableScoreFields.value })
const savingFields = ref(false)
const savingFieldsError = ref(false)
const settingsLocked = computed(() => loading.value || savingFields.value)
let disposed = false

const hasUnsavedFields = computed(() => configurableScoreFields.some(({ key }) => isScoreFieldAvailable(availableScoreFields.value, key)
	!== isScoreFieldAvailable(savedScoreFields.value, key)))

const fieldSaveStatus = computed(() => {
	if (savingFieldsError.value) {
		return t('Failed to update settings.')
	}

	if (savingFields.value) {
		return t('Saving…')
	}

	if (hasUnsavedFields.value) {
		return t('Unsaved changes')
	}

	return t('Saved')
})

const debouncedSave = debounce(saveAvailableScoreFields, 800)

/**
 * Warn before leaving the page with unconfirmed settings.
 *
 * @param event The browser unload event
 */
function preventUnsavedChanges(event: BeforeUnloadEvent) {
	if (hasUnsavedFields.value || settingsLocked.value) {
		event.preventDefault()
		event.returnValue = ''
	}
}

onMounted(() => window.addEventListener('beforeunload', preventUnsavedChanges))

onUnmounted(() => {
	disposed = true
	debouncedSave.cancel()
	window.removeEventListener('beforeunload', preventUnsavedChanges)
})

/**
 * Handle group selection changes.
 *
 * @param newGroups The selected group IDs
 */
async function onGroupsChanged(newGroups: string[]) {
	if (settingsLocked.value) {
		return
	}

	loading.value = true

	try {
		await tryShowError(async () => {
			if (isPasswordConfirmationRequired(PwdConfirmationMode.Lax)) {
				await confirmPassword()
			}

			const response = await apiClients.admin.adminPostEditGroups({ editGroups: newGroups })
			allowedGroups.value = response.data.ocs.data.editGroups

			showSuccess(t('Settings updated successfully.'))
		}, t('Failed to update settings.') + ' ')
	} finally {
		loading.value = false
	}
}

/**
 * Update the desired availability of a score field.
 *
 * @param field The score field to update
 * @param available Whether the field should be available
 */
function onFieldChanged(field: ConfigurableScoreField, available: boolean) {
	if (settingsLocked.value) {
		return
	}

	savingFieldsError.value = false
	availableScoreFields.value = {
		...availableScoreFields.value,
		[field]: available,
	}

	debouncedSave()
}

/**
 * Save pending score field availability settings.
 */
async function saveAvailableScoreFields() {
	if (disposed || !hasUnsavedFields.value) {
		return
	}

	if (settingsLocked.value) {
		debouncedSave()
		return
	}

	savingFields.value = true
	savingFieldsError.value = false

	try {
		const saved = await tryShowError(async () => {
			if (isPasswordConfirmationRequired(PwdConfirmationMode.Lax)) {
				await confirmPassword()
			}

			if (disposed) {
				return false
			}

			const fields = { ...availableScoreFields.value }
			const response = await apiClients.admin.adminPostAvailableScoreFields({ fields })
			savedScoreFields.value = { ...response.data.ocs.data.fields }

			return true
		}, t('Failed to update settings.') + ' ')

		if (disposed) {
			return
		}

		if (!saved) {
			savingFieldsError.value = true
		}

		availableScoreFields.value = { ...savedScoreFields.value }
	} finally {
		savingFields.value = false
	}
}
</script>

<style lang="scss" scoped>
.group_selection {
	display: flex;
	flex-direction: column;
	gap: var(--default-grid-baseline)
}

.save-icon-container {
	display: flex;
	align-items: center;
	justify-content: flex-end;
	gap: var(--default-grid-baseline);
	margin-top: var(--default-grid-baseline);
}
</style>
