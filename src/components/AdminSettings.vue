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
				:disabled="savingFields"
				@update:modelValue="onFieldChanged(field.key, $event)" />
		</NcFormBox>
	</NcSettingsSection>
</template>

<script setup lang="ts">
import type { ConfigurableScoreField } from '@/utils/scoreFieldAvailability'

import { showSuccess } from '@nextcloud/dialogs'
import { loadState } from '@nextcloud/initial-state'
import { confirmPassword, isPasswordConfirmationRequired, PwdConfirmationMode } from '@nextcloud/password-confirmation'
import { ref } from 'vue'
import NcFormBox from '@nextcloud/vue/components/NcFormBox'
import NcFormBoxSwitch from '@nextcloud/vue/components/NcFormBoxSwitch'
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
const savingFields = ref(false)

/**
 * Handle group selection changes.
 *
 * @param newGroups The selected group IDs
 */
async function onGroupsChanged(newGroups: string[]) {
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
 * Update the instance-wide availability of a score field.
 *
 * @param field The score field to update
 * @param available Whether the field should be available
 */
async function onFieldChanged(field: ConfigurableScoreField, available: boolean) {
	if (savingFields.value) {
		return
	}

	savingFields.value = true

	try {
		await tryShowError(async () => {
			if (isPasswordConfirmationRequired(PwdConfirmationMode.Lax)) {
				await confirmPassword()
			}

			const fields = {
				...availableScoreFields.value,
				[field]: available,
			}

			const response = await apiClients.admin.adminPostAvailableScoreFields({ fields })
			availableScoreFields.value = { ...response.data.ocs.data.fields }

			showSuccess(t('Settings updated successfully.'))
		}, t('Failed to update settings.') + ' ')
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
</style>
