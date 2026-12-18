<template>
	<div v-if="supported"
		ref="element"
		class="clef-preview"
		:class="{ compact }"
		aria-hidden="true" />
	<HelpIcon v-else :size="32" />
</template>

<script setup lang="ts">
import type { Clef } from '@/api/generated/openapi/data-contracts'

import { Renderer, Stave } from 'vexflow'
import { computed, nextTick, ref, watch } from 'vue'
import { HelpIcon } from '@/icons/vue-material'
import { getClefRendering } from '@/utils/clefRendering'

const props = withDefaults(defineProps<{ clef: Pick<Clef, 'sign' | 'line' | 'octave'>, compact?: boolean }>(), { compact: false })
const element = ref<HTMLDivElement>()
const rendering = computed(() => getClefRendering(props.clef))
const supported = computed(() => !!rendering.value)

watch(rendering, async () => {
	await nextTick()
	if (!element.value || !rendering.value) {
		return
	}
	element.value.replaceChildren()
	const renderer = new Renderer(element.value, Renderer.Backends.SVG)
	renderer.resize(86, 90)
	const context = renderer.getContext()
	context.setFillStyle('currentColor')
	context.setStrokeStyle('currentColor')
	new Stave(0, 8, 84).addClef(rendering.value.type, 'default', rendering.value.annotation).setContext(context).draw()
}, { immediate: true })
</script>

<style scoped>
.clef-preview {
	width: 86px;
	height: 90px;
	color: var(--color-main-text);
}

.clef-preview.compact {
	width: 39px;
	height: 41px;
}

.clef-preview.compact :deep(svg) {
	transform: scale(.45);
	transform-origin: left top;
}
</style>
