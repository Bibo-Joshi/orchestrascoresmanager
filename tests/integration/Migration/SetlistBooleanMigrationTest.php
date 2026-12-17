<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use OC\DB\Connection;
use OC\DB\MigrationService;
use OC\DB\SchemaChecker;
use OC\DB\SchemaWrapper;
use OC\Migration\NullOutput;
use OCA\OrchestraScoresManager\Migration\Version002002002Date20261217000000;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SetlistBooleanMigrationTest extends TestCase {
	private function schemaTable(Table $table): object {
		if (interface_exists(\OCP\DB\Schema\ITable::class)) {
			return new \OC\DB\Schema\Table($table);
		}
		return $table;
	}

	#[TestWith([false, false])]
	#[TestWith([true, false])]
	#[TestWith([false, true])]
	#[TestWith([true, true])]
	public function testSchemaChangeMakesBothFlagsNonNullable(bool $draftNotNull, bool $publishedNotNull): void {
		$table = new Table('oc_osm_setlists');
		$table->addColumn('is_draft', 'boolean', ['notnull' => $draftNotNull, 'default' => false]);
		$table->addColumn('is_published', 'boolean', ['notnull' => $publishedNotNull, 'default' => false]);
		$table->addColumn('title', 'string', ['notnull' => true, 'length' => 300]);

		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('getTable')->with('osm_setlists')->willReturn($this->schemaTable($table));
		$db = $this->createMock(IDBConnection::class);
		$db->method('getDatabaseProvider')->willReturn(IDBConnection::PLATFORM_SQLITE);
		$migration = new Version002002002Date20261217000000($db);
		$output = $this->createMock(IOutput::class);

		for ($i = 0; $i < 2; $i++) {
			$this->assertSame($schema, $migration->changeSchema($output, static fn (): ISchemaWrapper => $schema, []));
			foreach (['is_draft', 'is_published'] as $name) {
				$this->assertTrue($table->getColumn($name)->getNotnull());
				$this->assertFalse($table->getColumn($name)->getDefault());
			}
			$this->assertSame(300, $table->getColumn('title')->getLength());
		}
	}

	public function testOracleDoesNotReadOrChangeDataOrSchema(): void {
		$db = $this->createMock(IDBConnection::class);
		$db->method('getDatabaseProvider')->willReturn(IDBConnection::PLATFORM_ORACLE);
		$db->expects($this->never())->method('getQueryBuilder');
		$schemaClosure = static function (): ISchemaWrapper {
			self::fail('Oracle must not read or change the schema');
		};
		$migration = new Version002002002Date20261217000000($db);
		$output = $this->createMock(IOutput::class);

		$migration->preSchemaChange($output, $schemaClosure, []);
		$this->assertNull($migration->changeSchema($output, $schemaClosure, []));
	}

	public function testFreshSchemaMatchesMigrationReplay(): void {
		if (!class_exists(\OC::class)) {
			$this->markTestSkipped('A Nextcloud database connection is required');
		}

		$db = \OC::$server->get(IDBConnection::class);
		if ($db->getDatabaseProvider() === IDBConnection::PLATFORM_ORACLE) {
			$this->markTestSkipped('Oracle is outside the scope of this migration');
		}

		$connection = \OC::$server->get(Connection::class);
		$output = new NullOutput();
		$service = new MigrationService('orchestrascoresmanager', $connection, $output);
		$expected = new SchemaWrapper($connection, new Schema());
		foreach ($service->getAvailableVersions() as $version) {
			$service->createInstance($version)->changeSchema($output, static fn (): ISchemaWrapper => $expected, []);
		}
		$actual = $db->createSchema()->getTable($connection->getPrefix() . 'osm_setlists');

		foreach (['is_draft', 'is_published'] as $name) {
			$this->assertTrue($expected->getTable('osm_setlists')->getColumn($name)->getNotnull());
			$this->assertTrue($actual->getColumn($name)->getNotnull());
			$this->assertEquals($expected->getTable('osm_setlists')->getColumn($name)->getDefault(), $actual->getColumn($name)->getDefault());
		}
		if (class_exists(SchemaChecker::class)) {
			$findings = \OC::$server->get(SchemaChecker::class)->getFindings($connection->getPrefix() . 'osm_setlists');
			foreach ($findings as $finding) {
				$this->assertFalse(
					$finding['type'] === 'modified_column'
						&& in_array($finding['name'] ?? '', ['is_draft', 'is_published'], true)
						&& in_array('nullable', $finding['changes'] ?? [], true),
				);
			}
		}
	}

	public function testBackfillWithDatabaseQueryBuilder(): void {
		if (!class_exists(\OC::class)) {
			$this->markTestSkipped('A Nextcloud database connection is required');
		}

		$db = \OC::$server->get(IDBConnection::class);
		if ($db->getDatabaseProvider() === IDBConnection::PLATFORM_ORACLE) {
			$this->markTestSkipped('The migration intentionally skips Oracle');
		}
		if ($db->getDatabaseProvider() === IDBConnection::PLATFORM_POSTGRES) {
			$result = $db->executeQuery("SELECT CASE WHEN has_database_privilege(current_database(), 'TEMPORARY') THEN 1 ELSE 0 END AS allowed");
			$allowed = (int)$result->fetch()['allowed'];
			$result->closeCursor();
			if (!$allowed) {
				$this->markTestSkipped('PostgreSQL user lacks temporary table privileges');
			}
		}

		$name = 'osm_test_flags_' . bin2hex(random_bytes(6));
		$db->executeStatement('CREATE TEMPORARY TABLE *PREFIX*' . $name . ' (id INTEGER NOT NULL, is_draft BOOLEAN, is_published BOOLEAN, title VARCHAR(40) NOT NULL)');
		try {
			$db->executeStatement('INSERT INTO *PREFIX*' . $name . " (id, is_draft, is_published, title) VALUES
				(1, NULL, NULL, 'both null'),
				(2, NULL, FALSE, 'draft null false'),
				(3, NULL, TRUE, 'draft null true'),
				(4, FALSE, NULL, 'published null false'),
				(5, TRUE, NULL, 'published null true'),
				(6, FALSE, FALSE, 'false false'),
				(7, FALSE, TRUE, 'false true'),
				(8, TRUE, FALSE, 'true false'),
				(9, TRUE, TRUE, 'true true')");

			$query = $db->getQueryBuilder();
			$proxy = $this->createMock(IQueryBuilder::class);
			$proxy->method('update')->with('osm_setlists')->willReturnCallback(
				static fn (): IQueryBuilder => $query->update($name),
			);
			$proxy->method('createNamedParameter')->willReturnCallback(
				static fn ($value, $type) => $query->createNamedParameter($value, $type),
			);
			$proxy->method('expr')->willReturn($query->expr());
			$connection = $this->createMock(IDBConnection::class);
			$connection->method('getDatabaseProvider')->willReturn($db->getDatabaseProvider());
			$connection->method('getQueryBuilder')->willReturn($proxy);
			$migration = new Version002002002Date20261217000000($connection);
			$output = $this->createMock(IOutput::class);
			$schemaClosure = static function (): ISchemaWrapper {
				self::fail('Backfill must not need a schema');
			};

			$migration->preSchemaChange($output, $schemaClosure, []);
			$migration->preSchemaChange($output, $schemaClosure, []);

			$result = $db->executeQuery('SELECT id, CASE WHEN is_draft THEN 1 ELSE 0 END AS is_draft, CASE WHEN is_published THEN 1 ELSE 0 END AS is_published, title FROM *PREFIX*' . $name . ' ORDER BY id');
			$rows = $result->fetchAll();
			$result->closeCursor();
			$this->assertCount(9, $rows);
			$expected = [
				[1, 0, 'both null'], [1, 0, 'draft null false'], [1, 0, 'draft null true'],
				[1, 0, 'published null false'], [1, 0, 'published null true'],
				[0, 0, 'false false'], [0, 1, 'false true'], [1, 0, 'true false'], [1, 1, 'true true'],
			];
			foreach ($rows as $index => $row) {
				$this->assertSame($index + 1, (int)$row['id']);
				$this->assertSame($expected[$index], [(int)$row['is_draft'], (int)$row['is_published'], $row['title']]);
			}

			$db->executeStatement('DELETE FROM *PREFIX*' . $name);
			$migration->preSchemaChange($output, $schemaClosure, []);
			$result = $db->executeQuery('SELECT COUNT(*) AS row_count FROM *PREFIX*' . $name);
			$this->assertSame(0, (int)$result->fetch()['row_count']);
			$result->closeCursor();

			$db->executeStatement('DROP TABLE *PREFIX*' . $name);
			$this->expectException(\OCP\DB\Exception::class);
			$migration->preSchemaChange($output, $schemaClosure, []);
		} finally {
			$db->executeStatement('DROP TABLE IF EXISTS *PREFIX*' . $name);
		}
	}
}
