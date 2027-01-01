<template>
	<div class="score-parts-tab">
		<ContentStateWrapper
			:loading="loading"
			:error="loadError"
			:errorText="t('Could not load score parts and conductor’s scores.')"
			:isEmpty="false">
			<section>
				<div class="section-heading">
					<h2>{{ t('Conductor’s scores') }}</h2>
				</div>
				<p v-if="conductorScores.length === 0" class="empty-section">
					{{ t('No conductor’s scores') }}
				</p>
				<ul v-else class="entity-list">
					<NcListItem
						v-for="score in conductorScores"
						:key="score.id"
						:name="conductorTypeLabel(score.type)"
						forceDisplayActions
						@click.stop.prevent>
						<template #icon>
							<FullScoreIcon v-if="score.type === 'full'" :size="20" />
							<CondensedScoreIcon v-else :size="20" />
						</template>
						<template #subname>
							{{ score.description || '' }}
						</template>
						<template v-if="editable" #actions>
							<NcActionButton @click="editConductor(score)">
								<template #icon> <EditIcon :size="20" /> </template
								>{{ t('Edit conductor’s score') }}
							</NcActionButton>
							<NcActionButton @click="removeConductor(score)">
								<template #icon> <DeleteIcon :size="20" /> </template
								>{{ t('Delete conductor’s score') }}
							</NcActionButton>
						</template>
					</NcListItem>
				</ul>
				<NcButton
					v-if="editable && availableConductorTypes.length > 0"
					class="section-action"
					@click="editConductor(null)">
					<template #icon> <AddIcon :size="20" /> </template
					>{{ t('Add conductor’s score') }}
				</NcButton>
			</section>
			<hr class="section-separator" />
			<section>
				<div class="section-heading">
					<h2>{{ t('Parts') }}</h2>
				</div>
				<p v-if="parts.length === 0" class="empty-section">
					{{ t('No parts have been added to this score.') }}
				</p>
				<ul v-else class="entity-list">
					<template v-for="entry in parts" :key="entry.part.id">
						<ExpandableListItem
							v-if="entry.variants.length > 1"
							:name="entry.part.title"
							:expanded="expandedParts.has(entry.part.id)"
							:bold="true"
							@toggle="togglePart(entry.part.id)">
							<template #icon>
								<PartsIcon :size="20" />
							</template>
							<template #subname>
								{{ entry.part.description || '' }}
							</template>
							<template v-if="editable" #actions>
								<NcActionButton @click="editPart(entry.part)">
									<template #icon>
										<EditIcon :size="20" /> </template
									>{{ t('Edit part') }}
								</NcActionButton>
								<NcActionButton @click="addVariant(entry.part)">
									<template #icon>
										<AddIcon :size="20" /> </template
									>{{ t('Add variant') }}
								</NcActionButton>
								<NcActionButton @click="removePart(entry.part)">
									<template #icon>
										<DeleteIcon :size="20" /> </template
									>{{ t('Delete part and variants') }}
								</NcActionButton>
							</template>
							<template #nested>
								<NcListItem
									v-for="variant in entry.variants"
									:key="variant.id"
									:name="variantLabel(variant)"
									forceDisplayActions
									@click.stop.prevent>
									<template #icon>
										<ClefPreview
											v-if="clefFor(variant)"
											:clef="clefFor(variant)!"
											compact />
									</template>
									<template v-if="variant.description" #subname>
										{{ notationLabel(variant) }}
									</template>
									<template v-if="editable" #actions>
										<NcActionButton
											@click="editVariant(variant)">
											<template #icon>
												<EditIcon :size="20" /> </template
											>{{ t('Edit variant') }}
										</NcActionButton>
										<NcActionButton
											@click="removeVariant(variant)">
											<template #icon>
												<DeleteIcon :size="20" /> </template
											>{{ t('Delete variant') }}
										</NcActionButton>
									</template>
								</NcListItem>
							</template>
						</ExpandableListItem>
						<NcListItem
							v-else
							:name="entry.part.title"
							forceDisplayActions
							@click.stop.prevent>
							<template #icon>
								<ClefPreview
									v-if="
										entry.variants.length === 1
										&& clefFor(entry.variants[0]!)
									"
									:clef="clefFor(entry.variants[0]!)!"
									compact />
								<PartsIcon v-else :size="20" />
							</template>
							<template #subname>
								{{ singleVariantSubname(entry) }}
							</template>
							<template v-if="editable" #actions>
								<NcActionButton @click="editPart(entry.part)">
									<template #icon>
										<EditIcon :size="20" /> </template
									>{{ t('Edit part') }}
								</NcActionButton>
								<NcActionButton
									v-if="entry.variants.length === 1"
									@click="editVariant(entry.variants[0]!)">
									<template #icon>
										<EditIcon :size="20" /> </template
									>{{ t('Edit variant') }}
								</NcActionButton>
								<NcActionButton
									v-if="entry.variants.length === 1"
									@click="removeVariant(entry.variants[0]!)">
									<template #icon>
										<DeleteIcon :size="20" /> </template
									>{{ t('Delete variant') }}
								</NcActionButton>
								<NcActionButton @click="addVariant(entry.part)">
									<template #icon>
										<AddIcon :size="20" /> </template
									>{{ t('Add variant') }}
								</NcActionButton>
								<NcActionButton @click="removePart(entry.part)">
									<template #icon>
										<DeleteIcon :size="20" /> </template
									>{{ t('Delete part') }}
								</NcActionButton>
							</template>
						</NcListItem>
					</template>
				</ul>
				<NcButton
					v-if="editable"
					class="section-action"
					@click="editPart(null)">
					<template #icon> <AddIcon :size="20" /> </template
					>{{ t('Add part') }}
				</NcButton>
			</section>
		</ContentStateWrapper>
		<NcButton v-if="loadError && !loading" @click="load(true)">
			{{ t('Retry') }}
		</NcButton>
		<ConductorsScoreEditorDialog
			v-if="conductorEditorOpen"
			v-model:open="conductorEditorOpen"
			:scoreId="scoreId"
			:score="selectedConductor"
			:available="conductorScores" />
		<PartEditorDialog
			v-if="partEditorOpen"
			v-model:open="partEditorOpen"
			:scoreId="scoreId"
			:part="selectedPart" />
		<PartVariantEditorDialog
			v-if="variantEditorOpen && selectedVariantDraft"
			v-model:open="variantEditorOpen"
			:draft="selectedVariantDraft"
			:variant="selectedVariant"
			@save="saveVariant" />
	</div>
</template>

<script setup lang="ts">
import type {
	ConductorsScore,
	Part,
	PartApiPostPartVariantPayload,
	PartVariant,
	PartVariantApiPatchPartVariantPayload,
	PartWithVariants,
} from '@/api/generated/openapi/data-contracts'
import type { VariantDraft } from '@/types/parts'

import { showError } from '@nextcloud/dialogs'
import { spawnDialog } from '@nextcloud/vue/functions/dialog'
import { computed, onMounted, ref, watch } from 'vue'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcListItem from '@nextcloud/vue/components/NcListItem'
import ClefPreview from '@/components/ClefPreview.vue'
import ConductorsScoreEditorDialog from '@/components/ConductorsScoreEditorDialog.vue'
import ConfirmationDialog from '@/components/ConfirmationDialog.vue'
import ContentStateWrapper from '@/components/ContentStateWrapper.vue'
import ExpandableListItem from '@/components/ExpandableListItem.vue'
import PartEditorDialog from '@/components/PartEditorDialog.vue'
import PartVariantEditorDialog from '@/components/PartVariantEditorDialog.vue'
import {
	AddIcon,
	CondensedScoreIcon,
	DeleteIcon,
	EditIcon,
	FullScoreIcon,
	PartsIcon,
} from '@/icons/vue-material'
import { useClefAndNotationStore } from '@/stores/clefAndNotationStore'
import { useConductorsScoresStore } from '@/stores/conductorsScoresStore'
import {
	PartRefreshError,
	usePartsAndVariantsStore,
} from '@/stores/partsAndVariantsStore'
import { createVariantDraft } from '@/types/parts'
import { formatClef } from '@/utils/clefRendering'
import { tryShowError } from '@/utils/errorHandling'
import { t } from '@/utils/l10n'
import { formatTransposition } from '@/utils/musicalTerms'

const props = defineProps<{ scoreId: number; editable: boolean }>()
const partStore = usePartsAndVariantsStore()
const conductorStore = useConductorsScoresStore()
const clefStore = useClefAndNotationStore()
const localLoading = ref(false)
const localError = ref(false)
const conductorEditorOpen = ref(false)
const selectedConductor = ref<ConductorsScore | null>(null)
const partEditorOpen = ref(false)
const selectedPart = ref<Part | null>(null)
const expandedParts = ref(new Set<number>())
const variantEditorOpen = ref(false)
const selectedVariant = ref<PartVariant | null>(null)
const selectedVariantDraft = ref<VariantDraft | null>(null)

const parts = computed(() =>
	partStore
		.getParts(props.scoreId)
		.map((entry) => ({
			...entry,
			variants: [...entry.variants].sort((a, b) =>
				variantLabel(a).localeCompare(variantLabel(b)),
			),
		}))
		.sort((a, b) => a.part.title.localeCompare(b.part.title)),
)
const conductorScores = computed(() =>
	[...conductorStore.getScores(props.scoreId)].sort((a, b) =>
		conductorTypeLabel(a.type).localeCompare(conductorTypeLabel(b.type)),
	),
)
const availableConductorTypes = computed(() =>
	(['full', 'condensed'] as const).filter(
		(type) => !conductorScores.value.some((score) => score.type === type),
	),
)
const loading = computed(
	() =>
		localLoading.value
		|| partStore.isLoading(props.scoreId)
		|| conductorStore.isLoading(props.scoreId),
)
const loadError = computed(
	() =>
		localError.value
		|| partStore.hasError(props.scoreId)
		|| conductorStore.hasError(props.scoreId),
)

async function load(force = false): Promise<void> {
	localLoading.value = true
	localError.value = false
	try {
		const results = await Promise.allSettled([
			partStore.loadForScore(props.scoreId, force),
			conductorStore.loadForScore(props.scoreId, force),
		])
		localError.value = results.some((result) => result.status === 'rejected')
	} finally {
		localLoading.value = false
	}
}

onMounted(() => load())
watch(
	() => props.scoreId,
	() => load(),
	{ immediate: false },
)
watch(
	() => clefStore.notationRevision,
	(revision, previous) => {
		if (revision !== previous) {
			partStore.invalidate()
			load(true)
		}
	},
)

function togglePart(id: number): void {
	const expanded = new Set(expandedParts.value)
	if (expanded.has(id)) {
		expanded.delete(id)
	} else {
		expanded.add(id)
	}
	expandedParts.value = expanded
}

function conductorTypeLabel(type: 'full' | 'condensed'): string {
	return type === 'full' ? t('Full score') : t('Condensed score')
}

function clefFor(variant: PartVariant) {
	return clefStore.clefs.find((clef) => clef.id === variant.clefId)
}

function variantLabel(variant: PartVariant): string {
	return variant.description || notationLabel(variant)
}

function notationLabel(variant: PartVariant): string {
	const clef = clefFor(variant)
	const note = formatTransposition(variant.transposition)
	const notation = clef ? `${note} (${clef.title || formatClef(clef)})` : note
	return t('in {notation}', { notation })
}

function singleVariantSubname(entry: PartWithVariants): string {
	const variant = entry.variants[0]
	if (!variant) {
		return entry.part.description || ''
	}
	return [variant.description, notationLabel(variant), entry.part.description]
		.filter(Boolean)
		.join(' · ')
}

function editConductor(score: ConductorsScore | null): void {
	selectedConductor.value = score
	conductorEditorOpen.value = true
}

async function removeConductor(score: ConductorsScore): Promise<void> {
	const confirmed = await spawnDialog(ConfirmationDialog, {
		title: t('Delete conductor’s score'),
		// prettier-ignore
		message: t('Delete the {type} conductor’s score?', { type: conductorTypeLabel(score.type) }),
		countdown: null,
	})
	if (confirmed) {
		await tryShowError(
			() => conductorStore.deleteScore(score.id),
			t('Could not delete conductor’s score.'),
		)
	}
}

function editPart(part: Part | null): void {
	selectedPart.value = part
	partEditorOpen.value = true
}

async function removePart(part: Part): Promise<void> {
	const entry = partStore
		.getParts(props.scoreId)
		.find((item) => item.part.id === part.id)
	const count = entry?.variants.length ?? 0
	// prettier-ignore
	const message =
		count > 0
			? t('Delete "{name}" and its {count} variants?', { name: part.title, count })
			: t('Delete "{name}"?', { name: part.title })
	const confirmed = await spawnDialog(ConfirmationDialog, {
		title: t('Delete part'),
		message,
		countdown: null,
	})
	if (confirmed) {
		await tryShowError(
			() => partStore.deletePart(part.id),
			t('Could not delete part.'),
		)
	}
}

function addVariant(part: Part): void {
	selectedPart.value = part
	selectedVariant.value = null
	selectedVariantDraft.value = createVariantDraft()
	variantEditorOpen.value = true
}

function editVariant(variant: PartVariant): void {
	selectedVariant.value = variant
	selectedVariantDraft.value = createVariantDraft(variant)
	variantEditorOpen.value = true
}

function draftToPayload(
	draft: VariantDraft,
): PartApiPostPartVariantPayload & PartVariantApiPatchPartVariantPayload {
	if (draft.notationPresetId !== null) {
		return {
			notationPresetId: draft.notationPresetId,
			description: draft.description.trim(),
		}
	}
	return {
		clef: draft.newClef ?? { id: draft.clefId! },
		transposition: draft.transposition,
		description: draft.description.trim(),
	}
}

async function saveVariant(draft: VariantDraft): Promise<void> {
	const payload = draftToPayload(draft)
	try {
		await tryShowError(async () => {
			try {
				if (selectedVariant.value) {
					await partStore.updateVariant(selectedVariant.value.id, payload)
				} else if (selectedPart.value) {
					await partStore.createVariant(selectedPart.value.id, payload)
				}
			} catch (error) {
				if (!(error instanceof PartRefreshError)) {
					throw error
				}
				showError(
					// prettier-ignore
					t('The variant was saved, but its clef could not be loaded. Refresh the Parts tab before retrying.'),
				)
			}
		}, t('Could not save part variant.'))
	} finally {
		variantEditorOpen.value = false
	}
}

async function removeVariant(variant: PartVariant): Promise<void> {
	const confirmed = await spawnDialog(ConfirmationDialog, {
		title: t('Delete part variant'),
		message: t('Delete this part variant?'),
		countdown: null,
	})
	if (confirmed) {
		await tryShowError(
			() => partStore.deleteVariant(variant.id),
			t('Could not delete part variant.'),
		)
	}
}
</script>

<style scoped>
.score-parts-tab {
	display: flex;
	flex-direction: column;
	gap: 12px;
}
.section-heading {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 8px;
}
.section-heading h2 {
	margin: 0;
	font-size: 1.1rem;
}
.section-action {
	margin-top: 8px;
}
.section-separator {
	border: 0;
	border-top: 1px solid var(--color-border);
	width: 100%;
}
.entity-list {
	list-style: none;
	padding: 0;
	margin: 0;
}
.empty-section {
	color: var(--color-text-maxcontrast);
	margin-block: 8px;
}
</style>
