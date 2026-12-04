<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Create orchestra parts and their notation variants.
 *
 * @psalm-suppress UnusedClass - Migration class discovered by NextCloud framework
 */
class Version002002001Date20261203000001 extends SimpleMigrationStep {
	/**
	 * Create the parts and part variants tables when absent.
	 *
	 * @param IOutput $output Migration output
	 * @param Closure():ISchemaWrapper $schemaClosure Schema provider
	 * @param array $options Migration options
	 * @return ISchemaWrapper|null Updated schema
	 */
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();

		if (!$schema->hasTable('osm_parts')) {
			$parts = $schema->createTable('osm_parts');
			$parts->addColumn('id', Types::BIGINT, [
				'autoincrement' => true,
				'notnull' => true,
				'length' => 20,
				'unsigned' => true,
			]);
			$parts->addColumn('score_id', Types::BIGINT, [
				'notnull' => true,
				'length' => 20,
				'unsigned' => true,
			]);
			$parts->addColumn('title', Types::STRING, [
				'notnull' => true,
				'length' => 160,
			]);
			$parts->addColumn('description', Types::TEXT, [
				'notnull' => false,
			]);
			$parts->setPrimaryKey(['id']);
			$parts->addForeignKeyConstraint(
				$schema->getTable('osm_scores'),
				['score_id'],
				['id'],
				['onDelete' => 'CASCADE'],
				'fk_osm_parts_sc'
			);
			$parts->addIndex(['score_id'], 'idx_osm_parts_sc_id');
		}

		if (!$schema->hasTable('osm_part_variants')) {
			$variants = $schema->createTable('osm_part_variants');
			$variants->addColumn('id', Types::BIGINT, [
				'autoincrement' => true,
				'notnull' => true,
				'length' => 20,
				'unsigned' => true,
			]);
			$variants->addColumn('part_id', Types::BIGINT, [
				'notnull' => true,
				'length' => 20,
				'unsigned' => true,
			]);
			$variants->addColumn('clef_id', Types::BIGINT, [
				'notnull' => true,
				'length' => 20,
				'unsigned' => true,
			]);
			$variants->addColumn('transposition_diatonic', Types::INTEGER, [
				'notnull' => true,
				'default' => 0,
			]);
			$variants->addColumn('transposition_chromatic', Types::INTEGER, [
				'notnull' => true,
				'default' => 0,
			]);
			$variants->addColumn('transposition_octave', Types::INTEGER, [
				'notnull' => true,
				'default' => 0,
			]);
			$variants->addColumn('notation_preset_id', Types::BIGINT, [
				'notnull' => false,
				'length' => 20,
				'unsigned' => true,
			]);
			$variants->addColumn('description', Types::TEXT, [
				'notnull' => false,
			]);
			$variants->setPrimaryKey(['id']);
			$variants->addForeignKeyConstraint(
				$schema->getTable('osm_parts'),
				['part_id'],
				['id'],
				['onDelete' => 'CASCADE'],
				'fk_osm_pv_part'
			);
			$variants->addForeignKeyConstraint(
				$schema->getTable('osm_clefs'),
				['clef_id'],
				['id'],
				['onDelete' => 'RESTRICT'],
				'fk_osm_pv_clef'
			);
			$variants->addForeignKeyConstraint(
				$schema->getTable('osm_notation_presets'),
				['notation_preset_id'],
				['id'],
				['onDelete' => 'SET NULL'],
				'fk_osm_pv_np'
			);
			$variants->addIndex(['part_id'], 'idx_osm_pv_part_id');
			$variants->addIndex(['clef_id'], 'idx_osm_pv_clef_id');
			$variants->addIndex(['notation_preset_id'], 'idx_osm_pv_np_id');
		}

		return $schema;
	}
}
