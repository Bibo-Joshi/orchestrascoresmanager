<template>
	<div class="key-cell-editor" @keydown.esc.stop.prevent="cancel">
		<KeyPicker
			ref="picker"
			:modelValue="value"
			@select="confirmSelection" />
	</div>
</template>

<script setup lang="ts">
import type { ICellEditorParams } from 'ag-grid-community'
import type { MusicalKey } from '@/types/musicalKey'

import { nextTick, ref } from 'vue'
import KeyPicker from '@/components/KeyPicker.vue'
import { isMusicalKey } from '@/utils/musicalKeyUtils'

const props = defineProps<{
	params: ICellEditorParams<unknown, MusicalKey>
}>()

const picker = ref<InstanceType<typeof KeyPicker> | null>(null)

const value = ref<MusicalKey | null>(isMusicalKey(props.params.value)
	? { ...props.params.value }
	: null)

let confirmed = false

/**
 * Confirm the selected musical key and close the editor.
 *
 * @param key Selected musical key or null
 */
function confirmSelection(key: MusicalKey | null): void {
	value.value = key === null ? null : { ...key }
	confirmed = true
	props.params.stopEditing(true)
}

/**
 * Close the editor without committing a value.
 */
function cancel(): void {
	confirmed = false
	props.params.stopEditing(true)
}

/**
 * Return the final value to AG Grid.
 */
function getValue(): MusicalKey | null {
	return value.value
}

/**
 * Reject editing sessions without an explicit selection.
 */
function isCancelAfterEnd(): boolean {
	return !confirmed
}

/**
 * Focus the picker once the popup has been attached.
 */
async function afterGuiAttached(): Promise<void> {
	await nextTick()
	picker.value?.focus()
}

defineExpose({
	getValue,
	isCancelAfterEnd,
	afterGuiAttached,
})
</script>

<style scoped lang="scss">
.key-cell-editor {
	width: 324px;
	max-width: calc(100vw - 32px);
	box-sizing: border-box;
	padding: 12px;
	background: var(--color-main-background);
	color: var(--color-main-text);
}
</style>
