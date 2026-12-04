<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\PartVariant;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Policy\PartVariantPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\DB\Exception;
use OCP\IL10N;

/**
 * Business operations for part notation variants.
 */
class PartVariantService {
	/**
	 * Create the part variant service.
	 *
	 * @param PartVariantMapper $partVariantMapper Variant mapper
	 * @param PartService $partService Part service
	 * @param NotationPresetMapper $notationPresetMapper Preset matching mapper
	 * @param ClefService $clefService Clef resolver
	 * @param NotationPresetService $notationPresetService Preset resolver
	 * @param AuthorizationService $authorizationService Policy authorization service
	 * @param PartVariantPolicy $partVariantPolicy Variant authorization policy
	 * @param IL10N $l Localization service
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(
		private readonly PartVariantMapper $partVariantMapper,
		private readonly PartService $partService,
		private readonly NotationPresetMapper $notationPresetMapper,
		private readonly ClefService $clefService,
		private readonly NotationPresetService $notationPresetService,
		private readonly AuthorizationService $authorizationService,
		private readonly PartVariantPolicy $partVariantPolicy,
		private readonly IL10N $l,
	) {
	}

	/**
	 * Find a variant entity by ID.
	 *
	 * @param int $id Variant ID
	 * @return PartVariant Found variant
	 * @throws InvalidArgumentException If the variant does not exist
	 * @throws Exception
	 */
	public function find(int $id): PartVariant {
		$this->authorizationService->authorizePolicy($this->partVariantPolicy, PolicyInterface::ACTION_READ);
		try {
			return $this->partVariantMapper->find($id);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			throw new InvalidArgumentException($this->l->t('Part variant not found'));
		}
	}

	/**
	 * Get a serialized variant by ID.
	 *
	 * @param int $id Variant ID
	 * @return array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null} Serialized variant
	 * @throws InvalidArgumentException If the variant does not exist
	 * @throws Exception
	 */
	public function get(int $id): array {
		return $this->find($id)->jsonSerialize();
	}

	/**
	 * Get all serialized variants for a part.
	 *
	 * @param int $partId Parent part ID
	 * @return list<array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null}> Variants
	 * @throws InvalidArgumentException If the part does not exist
	 * @throws Exception
	 */
	public function getForPart(int $partId): array {
		$this->authorizationService->authorizePolicy($this->partVariantPolicy, PolicyInterface::ACTION_READ);
		$this->partService->findPartEntity($partId);
		return array_map(
			static fn (PartVariant $variant): array => $variant->jsonSerialize(),
			$this->partVariantMapper->findByPartId($partId),
		);
	}

	/**
	 * Create a variant using a preset ID or explicit clef and transposition.
	 *
	 * @param int $partId Parent part ID
	 * @param int|null $notationPresetId Existing preset ID
	 * @param array|null $clef Existing clef ID or a new clef payload
	 * @param array|null $transposition Complete transposition
	 * @param string|null $description Optional description
	 * @return array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null} Created variant
	 * @throws InvalidArgumentException If the parent or notation input is invalid
	 * @throws Exception
	 */
	public function create(
		int $partId,
		?int $notationPresetId = null,
		?array $clef = null,
		?array $transposition = null,
		?string $description = null,
	): array {
		$this->authorizationService->authorizePolicy($this->partVariantPolicy, PolicyInterface::ACTION_CREATE);
		$description = NotationInputValidator::normalize($description);
		$part = $this->partService->findPartEntity($partId);
		[$clefId, $values, $resolvedPresetId] = $this->resolveNotation($notationPresetId, $clef, $transposition);

		$variant = PartVariant::fromParams([
			'partId' => $part->getId(),
			'clefId' => $clefId,
			'transpositionDiatonic' => $values['diatonic'],
			'transpositionChromatic' => $values['chromatic'],
			'transpositionOctave' => $values['octave'],
			'notationPresetId' => $resolvedPresetId,
			'description' => $description,
		]);
		return $this->partVariantMapper->insert($variant)->jsonSerialize();
	}

	/**
	 * Update a variant using PATCH semantics.
	 *
	 * @param PartVariant $variant Existing variant
	 * @param int|null $notationPresetId Replacement preset ID, or null to leave unchanged
	 * @param array|null $clef Replacement clef payload, or null to leave unchanged
	 * @param array|null $transposition Replacement transposition, or null to leave unchanged
	 * @param string|null $description Replacement description, or null to leave unchanged
	 * @return array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null} Updated variant
	 * @throws InvalidArgumentException If the notation input is invalid
	 * @throws Exception
	 */
	public function update(
		PartVariant $variant,
		?int $notationPresetId = null,
		?array $clef = null,
		?array $transposition = null,
		?string $description = null,
	): array {
		$this->authorizationService->authorizePolicy($this->partVariantPolicy, PolicyInterface::ACTION_UPDATE, $variant);
		$this->partService->findPartEntity($variant->getPartId());

		if ($notationPresetId !== null || $clef !== null || $transposition !== null) {
			[$clefId, $values, $resolvedPresetId] = $this->resolveNotation(
				$notationPresetId,
				$clef,
				$transposition,
				$variant,
			);
			$variant->setClefId($clefId);
			$variant->setTranspositionDiatonic($values['diatonic']);
			$variant->setTranspositionChromatic($values['chromatic']);
			$variant->setTranspositionOctave($values['octave']);
			$variant->setNotationPresetId($resolvedPresetId);
		}
		if ($description !== null) {
			$variant->setDescription(NotationInputValidator::normalize($description));
		}

		return $this->partVariantMapper->update($variant)->jsonSerialize();
	}

	/**
	 * Delete a variant.
	 *
	 * @param int $id Variant ID
	 * @throws InvalidArgumentException If the variant does not exist
	 * @throws Exception
	 */
	public function delete(int $id): void {
		$this->authorizationService->authorizePolicy($this->partVariantPolicy, PolicyInterface::ACTION_DELETE);
		$variant = $this->find($id);
		$this->partService->findPartEntity($variant->getPartId());
		$this->partVariantMapper->delete($variant);
	}

	/**
	 * Resolve one supported notation input form into its own notation fields and preset link.
	 *
	 * @param int|null $notationPresetId Preset ID form
	 * @param array|null $clef Explicit clef form
	 * @param array|null $transposition Explicit transposition form
	 * @param PartVariant|null $stored Variant being updated
	 * @return array{int, array{diatonic: int, chromatic: int, octave: int}, int|null}
	 * @throws InvalidArgumentException If input is incomplete, ambiguous, or references missing entities
	 * @throws Exception
	 */
	private function resolveNotation(
		?int $notationPresetId,
		?array $clef,
		?array $transposition,
		?PartVariant $stored = null,
	): array {
		if ($notationPresetId !== null) {
			if ($clef !== null || $transposition !== null) {
				throw new InvalidArgumentException($this->l->t('Use either a notation preset or a clef and transposition'));
			}
			$preset = $this->findPreset($notationPresetId);
			return [
				$preset->getClefId(),
				$this->presetTransposition($preset),
				$preset->getId(),
			];
		}

		if ($stored === null && ($clef === null || $transposition === null)) {
			throw new InvalidArgumentException($this->l->t('Provide a notation preset or both a clef and transposition'));
		}
		if ($clef === null && $transposition === null) {
			throw new InvalidArgumentException($this->l->t('No notation changes were provided'));
		}

		if ($clef === null) {
			$clefId = $stored->getClefId();
			$this->clefService->findClefEntity($clefId);
		} else {
			$clefId = $this->clefService->resolveClef($clef)->getId();
		}
		$values = $transposition === null
			? $this->storedTransposition($stored)
			: $this->validateTransposition($transposition);
		$matches = $this->notationPresetMapper->findByClefAndTransposition(
			$clefId,
			$values['diatonic'],
			$values['chromatic'],
			$values['octave'],
		);

		if ($stored !== null && $stored->getNotationPresetId() !== null) {
			foreach ($matches as $match) {
				if ($match->getId() === $stored->getNotationPresetId()) {
					return [$clefId, $values, $match->getId()];
				}
			}
		}
		return [$clefId, $values, count($matches) === 1 ? $matches[0]->getId() : null];
	}

	/**
	 * Load a preset and translate missing records to the service's domain error.
	 *
	 * @param int $id Preset ID
	 * @return NotationPreset Found preset
	 * @throws InvalidArgumentException If the preset does not exist
	 * @throws Exception
	 */
	private function findPreset(int $id): NotationPreset {
		try {
			return $this->notationPresetService->findNotationPresetEntity($id);
		} catch (InvalidArgumentException) {
			throw new InvalidArgumentException($this->l->t('Notation preset not found'));
		}
	}

	/**
	 * Extract and validate a preset's transposition.
	 *
	 * @param NotationPreset $preset Preset entity
	 * @return array{diatonic: int, chromatic: int, octave: int} Transposition values
	 */
	private function presetTransposition(NotationPreset $preset): array {
		return [
			'diatonic' => $preset->getTranspositionDiatonic(),
			'chromatic' => $preset->getTranspositionChromatic(),
			'octave' => $preset->getTranspositionOctave(),
		];
	}

	/**
	 * Read a stored variant's transposition.
	 *
	 * @param PartVariant|null $variant Stored variant
	 * @return array{diatonic: int, chromatic: int, octave: int}
	 */
	private function storedTransposition(?PartVariant $variant): array {
		return [
			'diatonic' => $variant->getTranspositionDiatonic(),
			'chromatic' => $variant->getTranspositionChromatic(),
			'octave' => $variant->getTranspositionOctave(),
		];
	}

	/**
	 * Validate the complete transposition object.
	 *
	 * @param array $transposition User-provided transposition
	 * @return array{diatonic: int, chromatic: int, octave: int}
	 * @throws InvalidArgumentException If keys or values are invalid
	 */
	private function validateTransposition(array $transposition): array {
		$keys = ['diatonic', 'chromatic', 'octave'];
		if (
			count($transposition) !== count($keys)
			|| array_diff(array_keys($transposition), $keys) !== []
			|| array_diff($keys, array_keys($transposition)) !== []
		) {
			throw new InvalidArgumentException($this->l->t('Transposition must contain diatonic, chromatic, and octave values'));
		}
		foreach ($keys as $key) {
			if (!is_int($transposition[$key])) {
				throw new InvalidArgumentException($this->l->t('Transposition values must be integers'));
			}
		}
		return [
			'diatonic' => $transposition['diatonic'],
			'chromatic' => $transposition['chromatic'],
			'octave' => $transposition['octave'],
		];
	}
}
