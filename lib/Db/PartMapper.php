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
 * Database mapper for score parts.
 *
 * @extends QBMapper<Part>
 */
class PartMapper extends QBMapper {
	/**
	 * Create the part mapper.
	 *
	 * @param IDBConnection $db Database connection
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'osm_parts', Part::class);
	}

	/**
	 * Find a part by ID.
	 *
	 * @param int $id Part ID
	 * @return Part Found part
	 * @throws DoesNotExistException
	 * @throws MultipleObjectsReturnedException
	 * @throws Exception
	 */
	public function find(int $id): Part {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	/**
	 * Find all parts belonging to a score, ordered by ID.
	 *
	 * @param int $scoreId Score ID
	 * @return list<Part> Matching parts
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
	 * Delete all parts belonging to a score.
	 *
	 * @param int $scoreId Score ID
	 * @return int Number of deleted parts
	 * @throws Exception
	 */
	public function deleteByScoreId(int $scoreId): int {
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->eq('score_id', $qb->createNamedParameter($scoreId, IQueryBuilder::PARAM_INT)));
		return $qb->executeStatement();
	}
}
