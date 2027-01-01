<template>
	<div class="clef-preview" :class="{ compact }" aria-hidden="true">
		<div v-if="supported" ref="element" class="clef-preview__notation" />
		<HelpIcon v-else :size="compact ? 32 : 86" />
	</div>
</template>

<script setup lang="ts">
import type { Clef } from '@/api/generated/openapi/data-contracts'

import { Renderer, Stave } from 'vexflow'
import { computed, nextTick, ref, watch } from 'vue'
import { HelpIcon } from '@/icons/vue-material'
import { getClefRendering } from '@/utils/clefRendering'

const props = withDefaults(
	defineProps<{
		clef: Pick<Clef, 'sign' | 'line' | 'octave'>
		compact?: boolean
	}>(),
	{ compact: false },
)
const element = ref<HTMLDivElement>()
const rendering = computed(() => getClefRendering(props.clef))
const supported = computed(() => !!rendering.value)

watch(
	() => [props.clef.sign, props.clef.line, props.clef.octave],
	async () => {
		await nextTick()
		if (!element.value) {
			return
		}
		element.value.replaceChildren()
		if (!rendering.value) {
			return
		}
		const renderer = new Renderer(element.value, Renderer.Backends.SVG)
		renderer.resize(86, 90)
		const context = renderer.getContext()
		context.setFillStyle('currentColor')
		context.setStrokeStyle('currentColor')
		// VexFlow positions the first staff line 40px below the stave's y coordinate.
		new Stave(0, -16, 84)
			.addClef(rendering.value.type, 'default', rendering.value.annotation)
			.setContext(context)
			.draw()
	},
	{ immediate: true },
)
</script>

<style scoped>
.clef-preview {
	position: relative;
	width: 86px;
	height: 90px;
	display: flex;
	align-items: center;
	justify-content: center;
	flex: 0 0 auto;
	color: var(--color-main-text);
}

.clef-preview.compact {
	width: 32px;
	height: 32px;
}

.clef-preview__notation {
	width: 86px;
	height: 90px;
}

.clef-preview.compact .clef-preview__notation {
	position: absolute;
	top: 50%;
	left: 50%;
	transform: translate(-50%, -50%) scale(0.35);
	transform-origin: center;
}

@media (min-width: 768px) {
	.clef-preview.compact {
		margin-inline-end: 8px;
	}
}
</style>
