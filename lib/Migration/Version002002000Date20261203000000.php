<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Create the clefs and notation presets tables.
 *
 * Notation preset references use a RESTRICT foreign key; clef uniqueness and enum values are validated by services.
 *
 * @psalm-suppress UnusedClass - Migration class discovered by NextCloud framework
 */
class Version002002000Date20261203000000 extends SimpleMigrationStep {
	/**
	 * No pre-schema changes are needed.
	 *
	 * @param IOutput $output Migration output
	 * @param Closure():ISchemaWrapper $schemaClosure Schema provider
	 * @param array $options Migration options
	 */
	public function preSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
	}

	/**
	 * Create clef and notation preset tables if they do not already exist.
	 *
	 * @param IOutput $output Migration output
	 * @param Closure():ISchemaWrapper $schemaClosure Schema provider
	 * @param array $options Migration options
	 * @return ISchemaWrapper|null Updated schema
	 */
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();

		if (!$schema->hasTable('osm_clefs')) {
			$clefs = $schema->createTable('osm_clefs');
			$clefs->addColumn('id', Types::BIGINT, [
				'autoincrement' => true,
				'notnull' => true,
				'length' => 20,
				'unsigned' => true,
			]);
			$clefs->addColumn('sign', Types::STRING, [
				'notnull' => true,
				'length' => 16,
			]);
			$clefs->addColumn('line', Types::INTEGER, [
				'notnull' => false,
			]);
			$clefs->addColumn('octave', Types::INTEGER, [
				'notnull' => true,
				'default' => 0,
			]);
			$clefs->addColumn('title', Types::STRING, [
				'notnull' => false,
				'length' => 160,
			]);
			$clefs->setPrimaryKey(['id']);
		}

		if (!$schema->hasTable('osm_notation_presets')) {
			$presets = $schema->createTable('osm_notation_presets');
			$presets->addColumn('id', Types::BIGINT, [
				'autoincrement' => true,
				'notnull' => true,
				'length' => 20,
				'unsigned' => true,
			]);
			$presets->addColumn('clef_id', Types::BIGINT, [
				'notnull' => true,
				'length' => 20,
				'unsigned' => true,
			]);
			$presets->addColumn('transposition_diatonic', Types::INTEGER, [
				'notnull' => true,
				'default' => 0,
			]);
			$presets->addColumn('transposition_chromatic', Types::INTEGER, [
				'notnull' => true,
				'default' => 0,
			]);
			$presets->addColumn('transposition_octave', Types::INTEGER, [
				'notnull' => true,
				'default' => 0,
			]);
			$presets->addColumn('title', Types::STRING, [
				'notnull' => true,
				'length' => 160,
			]);
			$presets->addColumn('description', Types::TEXT, [
				'notnull' => false,
			]);
			$presets->setPrimaryKey(['id']);
			$presets->addForeignKeyConstraint(
				$schema->getTable('osm_clefs'),
				['clef_id'],
				['id'],
				['onDelete' => 'RESTRICT'],
				'fk_osm_np_clef'
			);
			$presets->addIndex(['clef_id'], 'idx_osm_np_clef_id');
		}

		return $schema;
	}

	/**
	 * No post-schema changes are needed.
	 *
	 * @param IOutput $output Migration output
	 * @param Closure $schemaClosure Schema provider
	 * @param array $options Migration options
	 */
	public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
	}
}
