<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\Exception;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<ConductorsScore>
 */
class ConductorsScoreMapper extends QBMapper {
	/**
	 * Create the conductors score mapper.
	 *
	 * @param IDBConnection $db Database connection
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'osm_conductors_scores', ConductorsScore::class);
	}

	/**
	 * Find a conductors score by ID.
	 *
	 * @param int $id Conductors score ID
	 * @return ConductorsScore Found conductors score
	 * @throws MultipleObjectsReturnedException
	 * @throws DoesNotExistException
	 * @throws Exception
	 */
	public function find(int $id): ConductorsScore {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	/**
	 * Find all conductors scores for a score.
	 *
	 * @param int $scoreId Parent score ID
	 * @return list<ConductorsScore>
	 * @throws Exception
	 */
	public function findByScoreId(int $scoreId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('score_id', $qb->createNamedParameter($scoreId, IQueryBuilder::PARAM_INT)))
			->orderBy('id', 'ASC');
		return $this->findEntities($qb);
	}

	/**
	 * Find a score's conductors score of a given variant type.
	 *
	 * @param int $scoreId Parent score ID
	 * @param string $type Variant type
	 * @return ConductorsScore|null Matching conductors score, if present
	 * @throws MultipleObjectsReturnedException
	 * @throws Exception
	 */
	public function findByScoreIdAndType(int $scoreId, string $type): ?ConductorsScore {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('score_id', $qb->createNamedParameter($scoreId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('type', $qb->createNamedParameter($type)));
		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException) {
			return null;
		}
	}

	/**
	 * Delete all conductors scores belonging to a score.
	 *
	 * @param int $scoreId Parent score ID
	 * @throws Exception
	 */
	public function deleteByScoreId(int $scoreId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->eq('score_id', $qb->createNamedParameter($scoreId, IQueryBuilder::PARAM_INT)));
		$qb->executeStatement();
	}
}
