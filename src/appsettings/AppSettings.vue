<template>
	<NcAppSettingsDialog
		v-model:open="open"
		:name="t('Settings')"
		:showNavigation="true">
		<NcAppSettingsSection id="setlists" :name="t('Setlists')">
			<SetlistDefaultSettings />
		</NcAppSettingsSection>
		<NcAppSettingsSection
			v-if="editable"
			id="pdf-templates"
			:name="t('Setlist PDF-Export Templates')">
			<PdfTemplatesSettings />
		</NcAppSettingsSection>
		<NcAppSettingsSection v-if="editable" id="clefs" :name="t('Clefs')">
			<ClefSettings />
		</NcAppSettingsSection>
		<NcAppSettingsSection
			v-if="editable"
			id="notation-presets"
			:name="t('Notation presets')">
			<NotationPresetSettings />
		</NcAppSettingsSection>
	</NcAppSettingsDialog>
</template>

<script setup lang="ts">
import { loadState } from '@nextcloud/initial-state'
import { defineModel } from 'vue'
import NcAppSettingsDialog from '@nextcloud/vue/components/NcAppSettingsDialog'
import NcAppSettingsSection from '@nextcloud/vue/components/NcAppSettingsSection'
import ClefSettings from '@/appsettings/ClefSettings.vue'
import NotationPresetSettings from '@/appsettings/NotationPresetSettings.vue'
import PdfTemplatesSettings from '@/appsettings/PdfTemplatesSettings.vue'
import SetlistDefaultSettings from '@/appsettings/SetlistDefaultSettings.vue'
import { t } from '@/utils/l10n'

const open = defineModel<boolean>({ default: false })
const editable = loadState<boolean>('orchestrascoresmanager', 'editable', false)
</script>
