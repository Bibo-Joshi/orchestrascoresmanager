<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Create the conductors scores table.
 *
 * @psalm-suppress UnusedClass - Migration class discovered by NextCloud framework
 */
class Version002002002Date20261203000002 extends SimpleMigrationStep {
	/**
	 * Create the conductors scores table when absent.
	 *
	 * @param IOutput $output Migration output
	 * @param Closure():ISchemaWrapper $schemaClosure Schema provider
	 * @param array $options Migration options
	 * @return ISchemaWrapper|null Updated schema
	 */
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();

		if (!$schema->hasTable('osm_conductors_scores')) {
			$table = $schema->createTable('osm_conductors_scores');
			$table->addColumn('id', Types::BIGINT, [
				'autoincrement' => true,
				'notnull' => true,
				'length' => 20,
				'unsigned' => true,
			]);
			$table->addColumn('score_id', Types::BIGINT, [
				'notnull' => true,
				'length' => 20,
				'unsigned' => true,
			]);
			$table->addColumn('type', Types::STRING, [
				'notnull' => true,
				'length' => 16,
			]);
			$table->addColumn('description', Types::TEXT, [
				'notnull' => false,
			]);
			$table->setPrimaryKey(['id']);
			$table->addForeignKeyConstraint(
				$schema->getTable('osm_scores'),
				['score_id'],
				['id'],
				['onDelete' => 'CASCADE'],
				'fk_osm_cs_sc'
			);
			$table->addIndex(['score_id'], 'idx_osm_cs_sc_id');
			$table->addUniqueIndex(['score_id', 'type'], 'idx_osm_cs_uniq_sc_type');
		}

		return $schema;
	}
}
