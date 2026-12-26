<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Db\PartVariant;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Policy\PartVariantPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Utility\TextHelper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\DB\Exception;
use OCP\IDBConnection;
use OCP\IL10N;
use Throwable;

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
		private readonly IDBConnection $db,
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
	public function findPartVariantEntity(int $id): PartVariant {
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
	public function getPartVariantById(int $id): array {
		return $this->findPartVariantEntity($id)->jsonSerialize();
	}

	/**
	 * Get all serialized variants for a part.
	 *
	 * @param int $partId Parent part ID
	 * @return list<array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null}> Variants
	 * @throws InvalidArgumentException If the part does not exist
	 * @throws Exception
	 */
	public function getPartVariantsForPart(int $partId): array {
		$this->authorizationService->authorizePolicy($this->partVariantPolicy, PolicyInterface::ACTION_READ);
		$this->requirePart($partId);
		return array_map(
			static fn (PartVariant $variant): array => $variant->jsonSerialize(),
			$this->partVariantMapper->findByPartId($partId),
		);
	}

	/**
	 * Get variants for every part of a score with one database query.
	 *
	 * @param int $scoreId Score ID
	 * @return list<array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null}> Variants
	 * @throws Exception
	 */
	public function getPartVariantsForScore(int $scoreId): array {
		$this->authorizationService->authorizePolicy($this->partVariantPolicy, PolicyInterface::ACTION_READ);
		return array_map(
			static fn (PartVariant $variant): array => $variant->jsonSerialize(),
			$this->partVariantMapper->findByScoreId($scoreId),
		);
	}

	/**
	 * Create a variant using a preset ID or explicit clef and transposition.
	 *
	 * @param int $partId Parent part ID
	 * @param int|null $notationPresetId Existing preset ID
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null $clef Existing clef ID or a new clef payload
	 * @param array{diatonic: int, chromatic: int, octave: int}|null $transposition Complete transposition
	 * @param string|null $description Optional description
	 * @return array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null} Created variant
	 * @throws InvalidArgumentException If the parent or notation input is invalid
	 * @throws Exception
	 */
	public function createPartVariant(
		int $partId,
		?int $notationPresetId = null,
		?array $clef = null,
		?array $transposition = null,
		?string $description = null,
	): array {
		$this->db->beginTransaction();
		try {
			$result = $this->createPartVariantInTransaction($partId, $notationPresetId, $clef, $transposition, $description);
			$this->db->commit();
			return $result;
		} catch (Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/**
	 * Create a variant while the caller owns the active database transaction.
	 *
	 * @param int $partId Parent part ID
	 * @param int|null $notationPresetId Existing notation preset ID
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null $clef Existing clef ID or a new clef payload
	 * @param array{diatonic: int, chromatic: int, octave: int}|null $transposition Complete transposition
	 * @param string|null $description Optional description
	 * @return array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null} Created part variant
	 * @throws InvalidArgumentException If the parent or notation input is invalid
	 * @throws Exception
	 */
	public function createPartVariantInTransaction(
		int $partId,
		?int $notationPresetId = null,
		?array $clef = null,
		?array $transposition = null,
		?string $description = null,
	): array {
		$this->authorizationService->authorizePolicy($this->partVariantPolicy, PolicyInterface::ACTION_CREATE);
		$description = TextHelper::normalize($description);
		$part = $this->requirePart($partId);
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
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null $clef Replacement clef payload, or null to leave unchanged
	 * @param array{diatonic: int, chromatic: int, octave: int}|null $transposition Replacement transposition, or null to leave unchanged
	 * @param string|null $description Replacement description, or null to leave unchanged
	 * @return array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null} Updated variant
	 * @throws InvalidArgumentException If the notation input is invalid
	 * @throws Exception
	 */
	public function updatePartVariant(
		PartVariant $variant,
		?int $notationPresetId = null,
		?array $clef = null,
		?array $transposition = null,
		?string $description = null,
	): array {
		$this->db->beginTransaction();
		try {
			$result = $this->updatePartVariantInTransaction($variant, $notationPresetId, $clef, $transposition, $description);
			$this->db->commit();
			return $result;
		} catch (Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/**
	 * Update a variant while the caller owns the active database transaction.
	 *
	 * @param PartVariant $variant Existing variant
	 * @param int|null $notationPresetId Replacement preset ID, or null to leave unchanged
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null $clef Replacement clef payload
	 * @param array{diatonic: int, chromatic: int, octave: int}|null $transposition Replacement transposition
	 * @param string|null $description Replacement description
	 * @return array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null} Updated part variant
	 * @throws InvalidArgumentException If the notation input is invalid
	 * @throws Exception
	 */
	public function updatePartVariantInTransaction(
		PartVariant $variant,
		?int $notationPresetId = null,
		?array $clef = null,
		?array $transposition = null,
		?string $description = null,
	): array {
		$this->authorizationService->authorizePolicy($this->partVariantPolicy, PolicyInterface::ACTION_UPDATE, $variant);
		$this->requirePart($variant->getPartId());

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
			$variant->setDescription(TextHelper::normalize($description));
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
	public function deletePartVariant(int $id): void {
		$this->authorizationService->authorizePolicy($this->partVariantPolicy, PolicyInterface::ACTION_DELETE);
		$variant = $this->findPartVariantEntity($id);
		$this->requirePart($variant->getPartId());
		$this->partVariantMapper->delete($variant);
	}

	/**
	 * Resolve one supported notation input form into its own notation fields and preset link.
	 *
	 * @param int|null $notationPresetId Preset ID form
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null $clef Explicit clef form
	 * @param array{diatonic: int, chromatic: int, octave: int}|null $transposition Explicit transposition form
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

		if ($stored !== null && $clef === null && $transposition === null) {
			throw new InvalidArgumentException($this->l->t('No notation changes were provided'));
		}
		if ($stored === null && ($clef === null || $transposition === null)) {
			throw new InvalidArgumentException($this->l->t('Provide a part variant or both a clef and transposition'));
		}
		if ($clef === null) {
			$clefId = $stored->getClefId();
			$this->clefService->findClefEntity($clefId);
		} else {
			$clefId = $this->clefService->resolveClef($clef)->getId();
		}
		$values = $transposition === null
			? $this->storedTransposition($stored)
			: NotationInputValidator::validateTransposition($transposition, $this->translateNotation(...));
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
	 * Require the parent part for a variant operation.
	 *
	 * @param int $partId Parent part ID
	 * @return Part Existing parent part
	 * @throws InvalidArgumentException If the part does not exist
	 * @throws Exception
	 */
	private function requirePart(int $partId): Part {
		return $this->partService->findPartEntity($partId);
	}

	/**
	 * Translate a notation validation message.
	 *
	 * @param non-empty-string $message Message identifier
	 * @param list<int> $parameters Message parameters
	 */
	private function translateNotation(string $message, array $parameters): string {
		return $this->l->t($message, $parameters);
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
	 * @param PartVariant $variant Stored variant
	 * @return array{diatonic: int, chromatic: int, octave: int}
	 */
	private function storedTransposition(PartVariant $variant): array {
		return [
			'diatonic' => $variant->getTranspositionDiatonic(),
			'chromatic' => $variant->getTranspositionChromatic(),
			'octave' => $variant->getTranspositionOctave(),
		];
	}

}
