<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Policy\NotationPresetPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Utility\TextHelper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\DB\Exception;
use OCP\IDBConnection;
use OCP\IL10N;
use Throwable;

/**
 * Business operations for notation presets.
 */
class NotationPresetService {

	/**
	 * Create the notation preset service.
	 *
	 * @param NotationPresetMapper $notationPresetMapper Preset mapper
	 * @param PartVariantMapper $partVariantMapper Part variant mapper
	 * @param ClefService $clefService Clef resolver
	 * @param AuthorizationService $authorizationService Policy authorization service
	 * @param NotationPresetPolicy $notationPresetPolicy Preset authorization policy
	 * @param IDBConnection $db Database connection
	 * @param IL10N $l Localization service
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(
		private readonly NotationPresetMapper $notationPresetMapper,
		private readonly PartVariantMapper $partVariantMapper,
		private readonly ClefService $clefService,
		private readonly AuthorizationService $authorizationService,
		private readonly NotationPresetPolicy $notationPresetPolicy,
		private readonly IDBConnection $db,
		private readonly IL10N $l,
	) {
	}

	/**
	 * Find a notation preset entity by ID.
	 *
	 * @param int $id Preset ID
	 * @return NotationPreset Found preset entity
	 * @throws InvalidArgumentException If the preset does not exist
	 * @throws Exception
	 */
	public function findNotationPresetEntity(int $id): NotationPreset {
		$this->authorizationService->authorizePolicy($this->notationPresetPolicy, PolicyInterface::ACTION_READ);
		try {
			return $this->notationPresetMapper->find($id);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			throw new InvalidArgumentException($this->l->t('Notation preset not found'));
		}
	}

	/**
	 * Find and serialize a notation preset by ID.
	 *
	 * @param int $id Preset ID
	 * @return array{id: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, title: string, description: string|null} Serialized preset
	 * @throws InvalidArgumentException If the preset does not exist
	 * @throws Exception
	 */
	public function getNotationPresetById(int $id): array {
		return $this->findNotationPresetEntity($id)->jsonSerialize();
	}

	/**
	 * Return every notation preset as a serialized API object.
	 *
	 * @return list<array{id: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, title: string, description: string|null}> Presets
	 * @throws Exception
	 */
	public function getAllNotationPresets(): array {
		$this->authorizationService->authorizePolicy($this->notationPresetPolicy, PolicyInterface::ACTION_READ);
		return array_map(
			static fn (NotationPreset $preset): array => $preset->jsonSerialize(),
			$this->notationPresetMapper->findAll(),
		);
	}

	/**
	 * Resolve a clef and create a notation preset.
	 *
	 * @param array $clef Existing clef ID or new clef payload
	 * @param array $transposition Diatonic, chromatic, and octave transposition values
	 * @param string $title Required preset title
	 * @param string|null $description Optional description
	 * @return array{id: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, title: string, description: string|null} Created preset
	 * @throws InvalidArgumentException If the clef, transposition, title, or description is invalid
	 * @throws Exception
	 */
	public function createNotationPreset(array $clef, array $transposition, string $title, ?string $description = null): array {
		$this->authorizationService->authorizePolicy($this->notationPresetPolicy, PolicyInterface::ACTION_CREATE);

		$transposition = NotationInputValidator::validateTransposition($transposition, $this->translateNotation(...));
		$title = TextHelper::normalize($title) ?? '';
		$this->validateTitle($title);
		$description = TextHelper::normalize($description);
		$this->db->beginTransaction();
		try {
			$resolvedClef = $this->clefService->resolveClef($clef);
			$preset = NotationPreset::fromParams([
				'clefId' => $resolvedClef->getId(),
				'transpositionDiatonic' => $transposition['diatonic'],
				'transpositionChromatic' => $transposition['chromatic'],
				'transpositionOctave' => $transposition['octave'],
				'title' => $title,
				'description' => $description,
			]);
			$result = $this->notationPresetMapper->insert($preset)->jsonSerialize();
			$this->db->commit();
			return $result;
		} catch (Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/**
	 * Update a preset using PATCH semantics and return the complete object.
	 *
	 * @param NotationPreset $preset Existing preset
	 * @param array|null $clef Replacement clef payload, or null to leave unchanged
	 * @param array|null $transposition Replacement transposition, or null to leave unchanged
	 * @param string|null $title Replacement title, or null to leave unchanged
	 * @param string|null $description Replacement description, or null to leave unchanged
	 * @return array{id: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, title: string, description: string|null} Updated preset
	 * @throws InvalidArgumentException If a replacement value is invalid
	 * @throws Exception
	 */
	public function updateNotationPreset(
		NotationPreset $preset,
		?array $clef = null,
		?array $transposition = null,
		?string $title = null,
		?string $description = null,
	): array {
		$this->authorizationService->authorizePolicy($this->notationPresetPolicy, PolicyInterface::ACTION_UPDATE, $preset);

		$oldClefId = $preset->getClefId();
		$oldDiatonic = $preset->getTranspositionDiatonic();
		$oldChromatic = $preset->getTranspositionChromatic();
		$oldOctave = $preset->getTranspositionOctave();

		$this->db->beginTransaction();
		try {
			return $this->updateInTransaction($preset, $clef, $transposition, $title, $description, $oldClefId, $oldDiatonic, $oldChromatic, $oldOctave);
		} catch (Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/**
	 * Apply a preset update within its active transaction.
	 *
	 * @param NotationPreset $preset Preset to update
	 * @param array|null $clef Replacement clef
	 * @param array|null $transposition Replacement transposition
	 * @param string|null $title Replacement title
	 * @param string|null $description Replacement description
	 * @param int $oldClefId Previous clef ID
	 * @param int $oldDiatonic Previous diatonic interval
	 * @param int $oldChromatic Previous chromatic interval
	 * @param int $oldOctave Previous octave interval
	 * @return array{id: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, title: string, description: string|null} Updated preset
	 */
	private function updateInTransaction(
		NotationPreset $preset, ?array $clef, ?array $transposition, ?string $title, ?string $description,
		int $oldClefId, int $oldDiatonic, int $oldChromatic, int $oldOctave,
	): array {
		if ($clef !== null) {
			$preset->setClefId($this->clefService->resolveClef($clef)->getId());
		}
		if ($transposition !== null) {
			$validatedTransposition = NotationInputValidator::validateTransposition($transposition, $this->translateNotation(...));
			$preset->setTranspositionDiatonic($validatedTransposition['diatonic']);
			$preset->setTranspositionChromatic($validatedTransposition['chromatic']);
			$preset->setTranspositionOctave($validatedTransposition['octave']);
		}
		if ($title !== null) {
			$title = TextHelper::normalize($title) ?? '';
			$this->validateTitle($title);
			$preset->setTitle($title);
		}
		if ($description !== null) {
			$preset->setDescription(TextHelper::normalize($description));
		}

		$updated = $this->notationPresetMapper->update($preset);
		if (
			$oldClefId !== $updated->getClefId()
			|| $oldDiatonic !== $updated->getTranspositionDiatonic()
			|| $oldChromatic !== $updated->getTranspositionChromatic()
			|| $oldOctave !== $updated->getTranspositionOctave()
		) {
			$this->partVariantMapper->unlinkMismatchingForPreset($updated);
		}
		$this->db->commit();
		return $updated->jsonSerialize();
	}

	/**
	 * Delete a notation preset.
	 *
	 * @param int $id Preset ID
	 * @throws InvalidArgumentException If the preset does not exist
	 * @throws Exception
	 */
	public function deleteNotationPreset(int $id): void {
		$this->authorizationService->authorizePolicy($this->notationPresetPolicy, PolicyInterface::ACTION_DELETE);
		$preset = $this->findNotationPresetEntity($id);
		$this->partVariantMapper->unlinkNotationPreset($id);
		$this->notationPresetMapper->delete($preset);
	}

	/**
	 * Validate a preset title.
	 *
	 * @param string $title Normalized preset title
	 * @throws InvalidArgumentException If the title is empty or too long
	 */
	private function validateTitle(string $title): void {
		if ($title === '') {
			throw new InvalidArgumentException($this->l->t('Notation preset title is required'));
		}
		NotationInputValidator::validateTitleLength($title, fn (int $limit): string => $this->l->t('Notation preset title must not be longer than %d characters', [$limit]));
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

}
