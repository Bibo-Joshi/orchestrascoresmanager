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
 * Database mapper for clefs.
 *
 * @extends QBMapper<Clef>
 */
class ClefMapper extends QBMapper {
	/**
	 * Create the mapper for the clefs table.
	 *
	 * @param IDBConnection $db Database connection
	 * @param PartVariantMapper $partVariantMapper Part variant mapper
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(
		IDBConnection $db,
		private readonly NotationPresetMapper $notationPresetMapper,
		private readonly PartVariantMapper $partVariantMapper,
	) {
		parent::__construct($db, 'osm_clefs', Clef::class);
	}

	/**
	 * Find a clef by its ID.
	 *
	 * @param int $id Clef ID
	 * @return Clef Found clef
	 * @throws DoesNotExistException
	 * @throws MultipleObjectsReturnedException
	 * @throws Exception
	 */
	public function find(int $id): Clef {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	/**
	 * Find every clef.
	 *
	 * @return list<Clef>
	 * @throws Exception
	 */
	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->orderBy('id', 'ASC');
		return $this->findEntities($qb);
	}

	/**
	 * Find the first clef matching its full nullable tuple.
	 *
	 * @param string $sign Clef sign
	 * @param int|null $line Clef line
	 * @param int $octave Clef octave
	 * @param string|null $title Optional title
	 * @return Clef|null Matching clef, if any
	 * @throws Exception
	 */
	public function findByNotation(string $sign, ?int $line, int $octave, ?string $title): ?Clef {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('sign', $qb->createNamedParameter($sign)))
			->andWhere($line === null
				? $qb->expr()->isNull('line')
				: $qb->expr()->eq('line', $qb->createNamedParameter($line, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('octave', $qb->createNamedParameter($octave, IQueryBuilder::PARAM_INT)))
			->andWhere($title === null
				? $qb->expr()->isNull('title')
				: $qb->expr()->eq('title', $qb->createNamedParameter($title)))
			->orderBy('id', 'ASC')
			->setMaxResults(1);
		$clefs = $this->findEntities($qb);
		return $clefs[0] ?? null;
	}

	/**
	 * Check whether any notation preset references a clef.
	 *
	 * @param int $id Clef ID
	 * @return bool Whether the clef is referenced
	 * @throws Exception
	 * @psalm-suppress PossiblyUnusedMethod - Called by ClefService
	 */
	public function isInUse(int $id): bool {
		return $this->notationPresetMapper->existsByClefId($id) || $this->partVariantMapper->existsByClefId($id);
	}
}
