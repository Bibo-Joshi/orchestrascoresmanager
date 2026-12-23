<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Add BPM and musical key metadata to scores.
 *
 * The musical key is stored as a JSON-encoded object
 * containing the number of fifths and the mode.
 *
 * @psalm-suppress UnusedClass - Migration class discovered by NextCloud framework
 */
class Version002002003Date20261216000000 extends SimpleMigrationStep {

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();

		if ($schema->hasTable('osm_scores')) {
			$table = $schema->getTable('osm_scores');

			if (!$table->hasColumn('bpm')) {
				$table->addColumn('bpm', Types::INTEGER, [
					'notnull' => false,
				]);
			}

			if (!$table->hasColumn('musical_key')) {
				$table->addColumn('musical_key', Types::STRING, [
					'notnull' => false,
					'length' => 64,
				]);
			}
		}

		return $schema;
	}
}
