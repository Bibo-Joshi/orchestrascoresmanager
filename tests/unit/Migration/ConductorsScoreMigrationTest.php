<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Migration;

use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\BigIntType;
use Doctrine\DBAL\Types\StringType;
use Doctrine\DBAL\Types\TextType;
use OCA\OrchestraScoresManager\Migration\Version002002002Date20261203000002;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;

final class MigrationCompatibleTable extends Table {
	/**
	 * Accept either Nextcloud's foreign table object or DBAL's table name.
	 *
	 * @param string|Table $foreignTableName Foreign table
	 * @param list<string> $localColumnNames Local columns
	 * @param list<string> $foreignColumnNames Foreign columns
	 * @param array<string, mixed> $options Constraint options
	 * @param string|null $name Constraint name
	 * @return self Table containing the constraint
	 */
	public function addForeignKeyConstraint(
		$foreignTableName,
		array $localColumnNames,
		array $foreignColumnNames,
		array $options = [],
		$name = null,
	): self {
		return parent::addForeignKeyConstraint(
			$foreignTableName instanceof Table ? $foreignTableName->getName() : $foreignTableName,
			$localColumnNames,
			$foreignColumnNames,
			$options,
			$name,
		);
	}
}

final class ConductorsScoreMigrationTest extends TestCase {
	private function schemaTable(Table $table): object {
		if (interface_exists(\OCP\DB\Schema\ITable::class)) {
			return new \OC\DB\Schema\Table($table);
		}
		return $table;
	}

	public function testMigrationCreatesTableAndIndexes(): void {
		$scoreTable = new MigrationCompatibleTable('oc_osm_scores');
		$table = new MigrationCompatibleTable('oc_osm_conductors_scores');
		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')->with('osm_conductors_scores')->willReturn(false);
		$schema->expects($this->once())->method('createTable')->with('osm_conductors_scores')->willReturn($this->schemaTable($table));
		$schema->method('getTable')->with('osm_scores')->willReturn($this->schemaTable($scoreTable));

		$migration = new Version002002002Date20261203000002();
		$this->assertSame($schema, $migration->changeSchema(
			$this->createMock(IOutput::class),
			static fn (): ISchemaWrapper => $schema,
			[],
		));
		$this->assertTrue($table->getColumn('id')->getAutoincrement());
		$this->assertSame(['id'], $table->getPrimaryKey()->getColumns());
		$this->assertInstanceOf(BigIntType::class, $table->getColumn('score_id')->getType());
		$this->assertInstanceOf(StringType::class, $table->getColumn('type')->getType());
		$this->assertSame(16, $table->getColumn('type')->getLength());
		$this->assertInstanceOf(TextType::class, $table->getColumn('description')->getType());
		$this->assertFalse($table->getColumn('description')->getNotnull());
		$this->assertSame(['score_id'], $table->getForeignKeys()['fk_osm_cs_sc']->getLocalColumns());
		$this->assertSame(['id'], $table->getForeignKeys()['fk_osm_cs_sc']->getForeignColumns());
		$this->assertSame('CASCADE', $table->getForeignKeys()['fk_osm_cs_sc']->getOption('onDelete'));
		$this->assertSame(['score_id'], $table->getIndex('idx_osm_cs_sc_id')->getColumns());
		$this->assertTrue($table->getIndex('idx_osm_cs_uniq_sc_type')->isUnique());
		$this->assertSame(['score_id', 'type'], $table->getIndex('idx_osm_cs_uniq_sc_type')->getColumns());
	}

	public function testMigrationIsIdempotent(): void {
		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')->with('osm_conductors_scores')->willReturn(true);
		$schema->expects($this->never())->method('createTable');
		$migration = new Version002002002Date20261203000002();

		$this->assertSame($schema, $migration->changeSchema(
			$this->createMock(IOutput::class),
			static fn (): ISchemaWrapper => $schema,
			[],
		));
	}
}
