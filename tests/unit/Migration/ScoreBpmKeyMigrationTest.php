<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Migration;

use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\IntegerType;
use Doctrine\DBAL\Types\StringType;
use OCA\OrchestraScoresManager\Migration\Version002002003Date20261216000000;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;

final class ScoreBpmKeyMigrationTest extends TestCase {
	private function schemaTable(Table $table): object {
		if (interface_exists(\OCP\DB\Schema\ITable::class)) {
			return new \OC\DB\Schema\Table($table);
		}
		return $table;
	}

	private function createScoreTable(): Table {
		$table = new Table('oc_osm_scores');
		$table->addColumn('id', 'bigint');
		$table->addColumn('title', 'string', [
			'length' => 300,
		]);
		$table->setPrimaryKey(['id']);

		return $table;
	}

	private function runMigration(Table $table): void {
		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')
			->with('osm_scores')
			->willReturn(true);

		$schema->method('getTable')
			->with('osm_scores')
			->willReturn($this->schemaTable($table));

		$migration = new Version002002003Date20261216000000();

		$this->assertSame($schema, $migration->changeSchema(
			$this->createMock(IOutput::class),
			static fn (): ISchemaWrapper => $schema,
			[]
		));
	}

	public function testMigrationAddsNullableMetadataColumns(): void {
		$table = $this->createScoreTable();

		$this->runMigration($table);

		$this->assertTrue($table->hasColumn('bpm'));
		$this->assertTrue($table->hasColumn('musical_key'));

		$bpm = $table->getColumn('bpm');
		$this->assertInstanceOf(IntegerType::class, $bpm->getType());
		$this->assertFalse($bpm->getNotnull());
		$this->assertNull($bpm->getDefault());

		$key = $table->getColumn('musical_key');
		$this->assertInstanceOf(StringType::class, $key->getType());
		$this->assertFalse($key->getNotnull());
		$this->assertNull($key->getDefault());
		$this->assertSame(64, $key->getLength());
	}

	public function testMigrationPreservesExistingColumns(): void {
		$table = $this->createScoreTable();
		$id = $table->getColumn('id');
		$title = $table->getColumn('title');

		$this->runMigration($table);

		$this->assertSame($id, $table->getColumn('id'));
		$this->assertSame($title, $table->getColumn('title'));
		$this->assertSame(300, $title->getLength());
		$this->assertTrue($title->getNotnull());
		$this->assertSame(['id'], $table->getPrimaryKey()->getColumns());
	}

	public function testMigrationHandlesExistingBpmColumn(): void {
		$table = $this->createScoreTable();
		$bpm = $table->addColumn('bpm', 'integer', [
			'notnull' => false,
		]);

		$this->runMigration($table);

		$this->assertSame($bpm, $table->getColumn('bpm'));
		$this->assertTrue($table->hasColumn('musical_key'));
	}

	public function testMigrationHandlesExistingMusicalKeyColumn(): void {
		$table = $this->createScoreTable();
		$key = $table->addColumn('musical_key', 'string', [
			'notnull' => false,
			'length' => 64,
		]);

		$this->runMigration($table);

		$this->assertSame($key, $table->getColumn('musical_key'));
		$this->assertTrue($table->hasColumn('bpm'));
	}

	public function testMigrationIsIdempotent(): void {
		$table = $this->createScoreTable();

		$this->runMigration($table);

		$bpm = $table->getColumn('bpm');
		$key = $table->getColumn('musical_key');

		$this->runMigration($table);

		$this->assertSame($bpm, $table->getColumn('bpm'));
		$this->assertSame($key, $table->getColumn('musical_key'));
		$this->assertCount(4, $table->getColumns());
	}

	public function testMigrationHandlesMissingScoreTable(): void {
		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')
			->with('osm_scores')
			->willReturn(false);
		$schema->expects($this->never())->method('getTable');

		$migration = new Version002002003Date20261216000000();

		$this->assertSame($schema, $migration->changeSchema(
			$this->createMock(IOutput::class),
			static fn (): ISchemaWrapper => $schema,
			[]
		));
	}
}
