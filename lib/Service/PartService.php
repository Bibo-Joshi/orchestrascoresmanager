<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Db\PartMapper;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Policy\PartPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Utility\TextHelper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\DB\Exception;
use OCP\IDBConnection;
use OCP\IL10N;
use Throwable;

/**
 * Business operations for score parts.
 */
class PartService {
	private const MAX_TITLE_LENGTH = 160;

	/**
	 * Create the part service.
	 *
	 * @param PartMapper $partMapper Part mapper
	 * @param PartVariantMapper $partVariantMapper Variant mapper
	 * @param ScoreMapper $scoreMapper Score mapper
	 * @param IDBConnection $db Database connection for delete transactions
	 * @param AuthorizationService $authorizationService Policy authorization service
	 * @param PartPolicy $partPolicy Part authorization policy
	 * @param IL10N $l Localization service
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(
		private readonly PartMapper $partMapper,
		private readonly PartVariantMapper $partVariantMapper,
		private readonly ScoreMapper $scoreMapper,
		private readonly IDBConnection $db,
		private readonly AuthorizationService $authorizationService,
		private readonly PartPolicy $partPolicy,
		private readonly IL10N $l,
	) {
	}

	/**
	 * Find a part entity by ID.
	 *
	 * @param int $id Part ID
	 * @return Part Found part
	 * @throws InvalidArgumentException If the part does not exist
	 * @throws Exception
	 */
	public function findPartEntity(int $id): Part {
		$this->authorizationService->authorizePolicy($this->partPolicy, PolicyInterface::ACTION_READ);
		try {
			return $this->partMapper->find($id);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			throw new InvalidArgumentException($this->l->t('Part not found'));
		}
	}

	/**
	 * Get a serialized part by ID.
	 *
	 * @param int $id Part ID
	 * @return array{id: int, scoreId: int, title: string, description: string|null} Serialized part
	 * @throws InvalidArgumentException If the part does not exist
	 * @throws Exception
	 */
	public function getPartById(int $id): array {
		return $this->findPartEntity($id)->jsonSerialize();
	}

	/**
	 * Get all serialized parts for a score.
	 *
	 * @param int $scoreId Score ID
	 * @return list<array{id: int, scoreId: int, title: string, description: string|null}> Parts
	 * @throws InvalidArgumentException If the score does not exist
	 * @throws Exception
	 */
	public function getPartsForScore(int $scoreId): array {
		$this->authorizationService->authorizePolicy($this->partPolicy, PolicyInterface::ACTION_READ);
		$this->requireScore($scoreId);
		return array_map(static fn (Part $part): array => $part->jsonSerialize(), $this->partMapper->findByScoreId($scoreId));
	}

	/**
	 * Create a part for a score.
	 *
	 * @param int $scoreId Parent score ID
	 * @param string $title Part title
	 * @param string|null $description Optional description
	 * @return array{id: int, scoreId: int, title: string, description: string|null} Created part
	 * @throws InvalidArgumentException If the score or input is invalid
	 * @throws Exception
	 */
	public function createPart(int $scoreId, string $title, ?string $description = null): array {
		$this->authorizationService->authorizePolicy($this->partPolicy, PolicyInterface::ACTION_CREATE);

		$title = trim($title);
		$description = TextHelper::normalize($description);
		$this->validateTitle($title);
		$this->requireScore($scoreId);

		$part = Part::fromParams([
			'scoreId' => $scoreId,
			'title' => $title,
			'description' => $description,
		]);
		return $this->partMapper->insert($part)->jsonSerialize();
	}

	/**
	 * Update a part using PATCH semantics and return all serialized fields.
	 *
	 * @param Part $part Existing part
	 * @param string|null $title Replacement title, or null to leave unchanged
	 * @param string|null $description Replacement description, or null to leave unchanged
	 * @return array{id: int, scoreId: int, title: string, description: string|null} Updated part
	 * @throws InvalidArgumentException If the title is invalid
	 * @throws Exception
	 */
	public function updatePart(Part $part, ?string $title = null, ?string $description = null): array {
		$this->authorizationService->authorizePolicy($this->partPolicy, PolicyInterface::ACTION_UPDATE, $part);
		$this->requireScore($part->getScoreId());

		if ($title !== null) {
			$title = trim($title);
			$this->validateTitle($title);
			$part->setTitle($title);
		}
		if ($description !== null) {
			$part->setDescription(TextHelper::normalize($description));
		}
		return $this->partMapper->update($part)->jsonSerialize();
	}

	/**
	 * Delete a part and its variants atomically.
	 *
	 * @param int $id Part ID
	 * @throws InvalidArgumentException If the part does not exist
	 * @throws Exception
	 * @throws Throwable
	 */
	public function deletePart(int $id): void {
		$this->authorizationService->authorizePolicy($this->partPolicy, PolicyInterface::ACTION_DELETE);
		$part = $this->findPartEntity($id);

		$this->db->beginTransaction();
		try {
			$this->partVariantMapper->deleteByPartId($id);
			$this->partMapper->delete($part);
			$this->db->commit();
		} catch (Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/**
	 * Confirm that a parent score exists.
	 *
	 * @param int $scoreId Score ID
	 * @throws InvalidArgumentException If the score does not exist
	 * @throws Exception
	 */
	private function requireScore(int $scoreId): void {
		try {
			$this->scoreMapper->find($scoreId);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			throw new InvalidArgumentException($this->l->t('Score not found'));
		}
	}

	/**
	 * Validate the normalized part title.
	 *
	 * @param string $title Part title
	 * @throws InvalidArgumentException If the title is empty or too long
	 */
	private function validateTitle(string $title): void {
		if ($title === '') {
			throw new InvalidArgumentException($this->l->t('Part title is required'));
		}
		if (mb_strlen($title) > self::MAX_TITLE_LENGTH) {
			throw new InvalidArgumentException($this->l->t('Part title must not be longer than %d characters', [self::MAX_TITLE_LENGTH]));
		}
	}
}
