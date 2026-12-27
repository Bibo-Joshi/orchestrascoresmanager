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
 * Database mapper for part variants.
 *
 * @extends QBMapper<PartVariant>
 */
class PartVariantMapper extends QBMapper {
	/**
	 * Create the part variant mapper.
	 *
	 * @param IDBConnection $db Database connection
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'osm_part_variants', PartVariant::class);
	}

	/**
	 * Find a part variant by ID.
	 *
	 * @param int $id Variant ID
	 * @return PartVariant Found variant
	 * @throws DoesNotExistException
	 * @throws MultipleObjectsReturnedException
	 * @throws Exception
	 */
	public function find(int $id): PartVariant {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	/**
	 * Find variants belonging to a part, ordered by ID.
	 *
	 * @param int $partId Part ID
	 * @return list<PartVariant> Matching variants
	 * @throws Exception
	 */
	public function findByPartId(int $partId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('part_id', $qb->createNamedParameter($partId, IQueryBuilder::PARAM_INT)))
			->orderBy('id', 'ASC');
		return $this->findEntities($qb);
	}

	/**
	 * Find variants belonging to any part of a score in one query.
	 *
	 * @param int $scoreId Score ID
	 * @return list<PartVariant> Matching variants
	 * @throws Exception
	 */
	public function findByScoreId(int $scoreId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('variants.*')
			->from($this->getTableName(), 'variants')
			->innerJoin('variants', 'osm_parts', 'parts', $qb->expr()->eq('variants.part_id', 'parts.id'))
			->where($qb->expr()->eq('parts.score_id', $qb->createNamedParameter($scoreId, IQueryBuilder::PARAM_INT)))
			->orderBy('variants.part_id', 'ASC')
			->addOrderBy('variants.id', 'ASC');
		return $this->findEntities($qb);
	}

	/**
	 * Delete variants belonging to a part.
	 *
	 * @param int $partId Part ID
	 * @throws Exception
	 */
	public function deleteByPartId(int $partId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->eq('part_id', $qb->createNamedParameter($partId, IQueryBuilder::PARAM_INT)));
		$qb->executeStatement();
	}

	/**
	 * Delete variants belonging to any part of a score using a subquery.
	 *
	 * @param int $scoreId Score ID
	 * @throws Exception
	 */
	public function deleteByScoreId(int $scoreId): void {
		$qb = $this->db->getQueryBuilder();
		$sub = $this->db->getQueryBuilder();
		$sub->select('id')
			->from('osm_parts')
			->where($sub->expr()->eq('score_id', $qb->createNamedParameter($scoreId, IQueryBuilder::PARAM_INT)));
		$qb->delete($this->getTableName())
			->where($qb->expr()->in('part_id', $qb->createFunction($sub->getSQL())));
		$qb->executeStatement();
	}

	/**
	 * Clear references to a notation preset before it is deleted.
	 *
	 * @param int $presetId Preset ID
	 * @throws Exception
	 */
	public function unlinkNotationPreset(int $presetId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('notation_preset_id', $qb->createNamedParameter(null, IQueryBuilder::PARAM_NULL))
			->where($qb->expr()->eq('notation_preset_id', $qb->createNamedParameter($presetId, IQueryBuilder::PARAM_INT)));
		$qb->executeStatement();
	}

	/**
	 * Clear preset links whose variant notation no longer matches the preset.
	 *
	 * @param NotationPreset $preset Updated preset
	 * @throws Exception
	 */
	public function unlinkMismatchingForPreset(NotationPreset $preset): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('notation_preset_id', $qb->createNamedParameter(null, IQueryBuilder::PARAM_NULL))
			->where($qb->expr()->eq('notation_preset_id', $qb->createNamedParameter($preset->getId(), IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->orX(
				$qb->expr()->neq('clef_id', $qb->createNamedParameter($preset->getClefId(), IQueryBuilder::PARAM_INT)),
				$qb->expr()->neq('transposition_diatonic', $qb->createNamedParameter($preset->getTranspositionDiatonic(), IQueryBuilder::PARAM_INT)),
				$qb->expr()->neq('transposition_chromatic', $qb->createNamedParameter($preset->getTranspositionChromatic(), IQueryBuilder::PARAM_INT)),
				$qb->expr()->neq('transposition_octave', $qb->createNamedParameter($preset->getTranspositionOctave(), IQueryBuilder::PARAM_INT)),
			));
		$qb->executeStatement();
	}

	/**
	 * Check whether any part variant references a clef.
	 *
	 * @param int $clefId Clef ID
	 * @return bool Whether a variant references the clef
	 * @throws Exception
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
