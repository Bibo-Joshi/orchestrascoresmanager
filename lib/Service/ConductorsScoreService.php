<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\ConductorsScore;
use OCA\OrchestraScoresManager\Db\ConductorsScoreMapper;
use OCA\OrchestraScoresManager\Db\Enum\ConductorsScoreVariantType;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Policy\ConductorsScorePolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Utility\TextHelper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\DB\Exception;
use OCP\IL10N;

/**
 * Business operations for conductors scores.
 */
class ConductorsScoreService {
	/**
	 * Create the conductors score service.
	 *
	 * @param ConductorsScoreMapper $conductorsScoreMapper Conductors score mapper
	 * @param ScoreMapper $scoreMapper Parent score mapper
	 * @param AuthorizationService $authorizationService Policy authorization service
	 * @param ConductorsScorePolicy $conductorsScorePolicy Conductors score authorization policy
	 * @param IL10N $l Localization service
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(
		private readonly ConductorsScoreMapper $conductorsScoreMapper,
		private readonly ScoreMapper $scoreMapper,
		private readonly AuthorizationService $authorizationService,
		private readonly ConductorsScorePolicy $conductorsScorePolicy,
		private readonly IL10N $l,
	) {
	}

	/**
	 * Find a conductors score entity by ID.
	 *
	 * @param int $id Conductors score ID
	 * @return ConductorsScore Found conductors score
	 * @throws InvalidArgumentException If the conductors score or parent score does not exist
	 * @throws Exception
	 */
	public function find(int $id): ConductorsScore {
		$this->authorizationService->authorizePolicy($this->conductorsScorePolicy, PolicyInterface::ACTION_READ);
		try {
			$conductorsScore = $this->conductorsScoreMapper->find($id);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			throw new InvalidArgumentException($this->l->t('Conductors score not found'));
		}
		$this->requireScore($conductorsScore->getScoreId());
		return $conductorsScore;
	}

	/**
	 * Get a serialized conductors score by ID.
	 *
	 * @param int $id Conductors score ID
	 * @return array{id: int, scoreId: int, type: string, description: string|null} Serialized conductors score
	 * @throws InvalidArgumentException If the conductors score or parent score does not exist
	 * @throws Exception
	 */
	public function get(int $id): array {
		return $this->find($id)->jsonSerialize();
	}

	/**
	 * Get all serialized conductors scores for a score.
	 *
	 * @param int $scoreId Parent score ID
	 * @return list<array{id: int, scoreId: int, type: string, description: string|null}> Conductors scores
	 * @throws InvalidArgumentException If the score does not exist
	 * @throws Exception
	 */
	public function getForScore(int $scoreId): array {
		$this->authorizationService->authorizePolicy($this->conductorsScorePolicy, PolicyInterface::ACTION_READ);
		$this->requireScore($scoreId);
		return array_map(
			static fn (ConductorsScore $conductorsScore): array => $conductorsScore->jsonSerialize(),
			$this->conductorsScoreMapper->findByScoreId($scoreId),
		);
	}

	/**
	 * Create a conductors score variant for a score.
	 *
	 * @param int $scoreId Parent score ID
	 * @param string $type Conductors score variant type
	 * @param string|null $description Optional description
	 * @return array{id: int, scoreId: int, type: string, description: string|null} Created conductors score
	 * @throws InvalidArgumentException If the score is missing, the type is unsupported, or the variant exists
	 * @throws Exception
	 */
	public function create(int $scoreId, string $type, ?string $description = null): array {
		$this->authorizationService->authorizePolicy($this->conductorsScorePolicy, PolicyInterface::ACTION_CREATE);

		$type = trim($type);
		$description = TextHelper::normalize($description);
		$this->requireScore($scoreId);
		$variantType = $this->validateType($type);

		if ($this->conductorsScoreMapper->findByScoreIdAndType($scoreId, $variantType->value) !== null) {
			throw new InvalidArgumentException($this->l->t(
				'A conductor\'s score of type "%s" already exists for this score',
				[$variantType->value]
			));
		}

		$conductorsScore = ConductorsScore::fromParams([
			'scoreId' => $scoreId,
			'type' => $variantType->value,
			'description' => $description,
		]);
		return $this->conductorsScoreMapper->insert($conductorsScore)->jsonSerialize();
	}

	/**
	 * Update a conductors score using PATCH semantics.
	 *
	 * @param ConductorsScore $conductorsScore Existing conductors score
	 * @param string|null $type Replacement variant type, or null to leave unchanged
	 * @param string|null $description Replacement description, or null to leave unchanged
	 * @return array{id: int, scoreId: int, type: string, description: string|null} Updated conductors score
	 * @throws InvalidArgumentException If the type is unsupported or already exists, or the parent score is missing
	 * @throws Exception
	 */
	public function update(
		ConductorsScore $conductorsScore,
		?string $type = null,
		?string $description = null,
	): array {
		$this->authorizationService->authorizePolicy($this->conductorsScorePolicy, PolicyInterface::ACTION_UPDATE, $conductorsScore);
		$this->requireScore($conductorsScore->getScoreId());

		if ($type !== null) {
			$variantType = $this->validateType(trim($type));
			if ($variantType->value !== $conductorsScore->getType()) {
				if ($this->conductorsScoreMapper->findByScoreIdAndType($conductorsScore->getScoreId(), $variantType->value) !== null) {
					throw new InvalidArgumentException($this->l->t(
						'A conductor\'s score of type "%s" already exists for this score',
						[$variantType->value]
					));
				}
				$conductorsScore->setType($variantType->value);
			}
		}
		if ($description !== null) {
			$conductorsScore->setDescription(TextHelper::normalize($description));
		}

		return $this->conductorsScoreMapper->update($conductorsScore)->jsonSerialize();
	}

	/**
	 * Delete a conductors score.
	 *
	 * @param int $id Conductors score ID
	 * @throws InvalidArgumentException If the conductors score or parent score does not exist
	 * @throws Exception
	 */
	public function delete(int $id): void {
		$this->authorizationService->authorizePolicy($this->conductorsScorePolicy, PolicyInterface::ACTION_DELETE);
		$this->conductorsScoreMapper->delete($this->find($id));
	}

	/**
	 * Confirm that a parent score exists.
	 *
	 * @param int $scoreId Parent score ID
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
	 * Validate the normalized conductors score variant type.
	 *
	 * @param string $type Variant type
	 * @return ConductorsScoreVariantType Supported type
	 * @throws InvalidArgumentException If the type is unsupported
	 */
	private function validateType(string $type): ConductorsScoreVariantType {
		$variantType = ConductorsScoreVariantType::tryFrom($type);
		if ($variantType === null) {
			throw new InvalidArgumentException($this->l->t('Unsupported conductor\'s score variant type "%s"', [$type]));
		}
		return $variantType;
	}
}
