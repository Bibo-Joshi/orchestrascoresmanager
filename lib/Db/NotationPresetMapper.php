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
 * Database mapper for notation presets.
 *
 * @extends QBMapper<NotationPreset>
 */
class NotationPresetMapper extends QBMapper {
	/**
	 * Create the mapper for the notation presets table.
	 *
	 * @param IDBConnection $db Database connection
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'osm_notation_presets', NotationPreset::class);
	}

	/**
	 * Find a notation preset by its ID.
	 *
	 * @param int $id Preset ID
	 * @return NotationPreset Found preset
	 * @throws DoesNotExistException
	 * @throws MultipleObjectsReturnedException
	 * @throws Exception
	 */
	public function find(int $id): NotationPreset {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	/**
	 * Find every notation preset.
	 *
	 * @return list<NotationPreset>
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
	 * Find notation presets referencing a clef.
	 *
	 * @param int $clefId Clef ID
	 * @return list<NotationPreset>
	 * @throws Exception
	 * @psalm-suppress PossiblyUnusedMethod - Required by follow-up preset queries
	 */
	public function findByClefId(int $clefId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('clef_id', $qb->createNamedParameter($clefId, IQueryBuilder::PARAM_INT)))
			->orderBy('id', 'ASC');
		return $this->findEntities($qb);
	}

	/**
	 * Find presets matching a clef and exact transposition.
	 *
	 * @param int $clefId Clef ID
	 * @param int $diatonic Diatonic transposition
	 * @param int $chromatic Chromatic transposition
	 * @param int $octave Octave transposition
	 * @return list<NotationPreset> Matching presets
	 * @throws Exception
	 * @psalm-suppress PossiblyUnusedMethod - Used by the later part-variant PR
	 */
	public function findByClefAndTransposition(int $clefId, int $diatonic, int $chromatic, int $octave): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('clef_id', $qb->createNamedParameter($clefId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('transposition_diatonic', $qb->createNamedParameter($diatonic, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('transposition_chromatic', $qb->createNamedParameter($chromatic, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('transposition_octave', $qb->createNamedParameter($octave, IQueryBuilder::PARAM_INT)))
			->orderBy('id', 'ASC');
		return $this->findEntities($qb);
	}

	/**
	 * Check whether any preset references a clef.
	 *
	 * @param int $clefId Clef ID
	 * @return bool Whether at least one preset references the clef
	 * @throws Exception
	 * @psalm-suppress PossiblyUnusedMethod - Exposed as a clef-reference query
	 */
	public function existsByClefId(int $clefId): bool {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select('id')
			->from($this->getTableName())
			->where($qb->expr()->eq('clef_id', $qb->createNamedParameter($clefId, IQueryBuilder::PARAM_INT)))
			->setMaxResults(1)
			->executeQuery();
		return $result->fetchOne() !== false;
	}
}
