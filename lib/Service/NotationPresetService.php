<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Policy\NotationPresetPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\DB\Exception;
use OCP\IL10N;

/**
 * Business operations for notation presets.
 */
class NotationPresetService {
	private const MAX_DIATONIC_TRANSPOSITION = 35;
	private const MAX_CHROMATIC_TRANSPOSITION = 48;
	private const MAX_OCTAVE_TRANSPOSITION = 4;

	/**
	 * Create the notation preset service.
	 *
	 * @param NotationPresetMapper $notationPresetMapper Preset mapper
	 * @param PartVariantMapper $partVariantMapper Part variant mapper
	 * @param ClefService $clefService Clef resolver
	 * @param AuthorizationService $authorizationService Policy authorization service
	 * @param NotationPresetPolicy $notationPresetPolicy Preset authorization policy
	 * @param IL10N $l Localization service
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(
		private readonly NotationPresetMapper $notationPresetMapper,
		private readonly PartVariantMapper $partVariantMapper,
		private readonly ClefService $clefService,
		private readonly AuthorizationService $authorizationService,
		private readonly NotationPresetPolicy $notationPresetPolicy,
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

		$transposition = $this->validateTransposition($transposition);
		$title = NotationInputValidator::normalize($title) ?? '';
		$this->validateTitle($title);
		$description = NotationInputValidator::normalize($description);
		$resolvedClef = $this->clefService->resolveClef($clef);

		$preset = NotationPreset::fromParams([
			'clefId' => $resolvedClef->getId(),
			'transpositionDiatonic' => $transposition['diatonic'],
			'transpositionChromatic' => $transposition['chromatic'],
			'transpositionOctave' => $transposition['octave'],
			'title' => $title,
			'description' => $description,
		]);
		return $this->notationPresetMapper->insert($preset)->jsonSerialize();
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

		if ($clef !== null) {
			$preset->setClefId($this->clefService->resolveClef($clef)->getId());
		}
		if ($transposition !== null) {
			$validatedTransposition = $this->validateTransposition($transposition);
			$preset->setTranspositionDiatonic($validatedTransposition['diatonic']);
			$preset->setTranspositionChromatic($validatedTransposition['chromatic']);
			$preset->setTranspositionOctave($validatedTransposition['octave']);
		}
		if ($title !== null) {
			$title = NotationInputValidator::normalize($title) ?? '';
			$this->validateTitle($title);
			$preset->setTitle($title);
		}
		if ($description !== null) {
			$preset->setDescription(NotationInputValidator::normalize($description));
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
	 * Validate the complete transposition object.
	 *
	 * @param array $transposition Input transposition
	 * @return array{diatonic: int, chromatic: int, octave: int} Validated transposition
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
		$diatonic = $transposition['diatonic'] ?? null;
		$chromatic = $transposition['chromatic'] ?? null;
		$octave = $transposition['octave'] ?? null;
		if (!is_int($diatonic) || !is_int($chromatic) || !is_int($octave)) {
			throw new InvalidArgumentException($this->l->t('Transposition values must be integers'));
		}
		if ($diatonic < -self::MAX_DIATONIC_TRANSPOSITION || $diatonic > self::MAX_DIATONIC_TRANSPOSITION) {
			throw new InvalidArgumentException($this->l->t('Diatonic transposition must be between -%d and %d', [self::MAX_DIATONIC_TRANSPOSITION, self::MAX_DIATONIC_TRANSPOSITION]));
		}
		if ($chromatic < -self::MAX_CHROMATIC_TRANSPOSITION || $chromatic > self::MAX_CHROMATIC_TRANSPOSITION) {
			throw new InvalidArgumentException($this->l->t('Chromatic transposition must be between -%d and %d', [self::MAX_CHROMATIC_TRANSPOSITION, self::MAX_CHROMATIC_TRANSPOSITION]));
		}
		if ($octave < -self::MAX_OCTAVE_TRANSPOSITION || $octave > self::MAX_OCTAVE_TRANSPOSITION) {
			throw new InvalidArgumentException($this->l->t('Octave transposition must be between -%d and %d', [self::MAX_OCTAVE_TRANSPOSITION, self::MAX_OCTAVE_TRANSPOSITION]));
		}
		return ['diatonic' => $diatonic, 'chromatic' => $chromatic, 'octave' => $octave];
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
	 * Trim a string and map an empty value to null.
	 *
	 * @param string|null $value Input string
	 * @return string|null Normalized value
	 */
}
