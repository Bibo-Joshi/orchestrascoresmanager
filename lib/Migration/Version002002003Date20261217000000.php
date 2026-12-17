<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Repair setlist boolean columns created as nullable on older Nextcloud versions.
 *
 * @psalm-suppress UnusedClass - Migration class discovered by Nextcloud framework
 */
class Version002002003Date20261217000000 extends SimpleMigrationStep {
	/**
	 * @param IDBConnection $db Database connection
	 */
	public function __construct(
		private readonly IDBConnection $db,
	) {
	}

	/**
	 * Convert rows with incomplete flags into unpublished drafts before changing the schema.
	 *
	 * @param IOutput $output Migration output
	 * @param Closure():ISchemaWrapper $schemaClosure Schema provider
	 * @param array $options Migration options
	 */
	public function preSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		if ($this->db->getDatabaseProvider() === IDBConnection::PLATFORM_ORACLE) {
			return;
		}

		$query = $this->db->getQueryBuilder();
		$query->update('osm_setlists')
			->set('is_draft', $query->createNamedParameter(true, IQueryBuilder::PARAM_BOOL))
			->set('is_published', $query->createNamedParameter(false, IQueryBuilder::PARAM_BOOL))
			->where($query->expr()->orX(
				$query->expr()->isNull('is_draft'),
				$query->expr()->isNull('is_published'),
			))
			->executeStatement();
	}

	/**
	 * Make setlist flags non-nullable on non-Oracle databases.
	 *
	 * @param IOutput $output Migration output
	 * @param Closure():ISchemaWrapper $schemaClosure Schema provider
	 * @param array $options Migration options
	 * @return ISchemaWrapper|null Updated schema, or null on Oracle
	 */
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		if ($this->db->getDatabaseProvider() === IDBConnection::PLATFORM_ORACLE) {
			return null;
		}

		$schema = $schemaClosure();
		$table = $schema->getTable('osm_setlists');
		foreach (['is_draft', 'is_published'] as $name) {
			/** @var \Doctrine\DBAL\Schema\Column|\OCP\DB\Schema\IColumn $column */
			$column = $table->getColumn($name);
			$column->setNotnull(true);
		}

		return $schema;
	}
}
