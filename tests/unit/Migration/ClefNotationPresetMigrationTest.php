<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Migration;

use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\BigIntType;
use Doctrine\DBAL\Types\IntegerType;
use Doctrine\DBAL\Types\StringType;
use Doctrine\DBAL\Types\TextType;
use OCA\OrchestraScoresManager\Migration\Version002002000Date20261203000000;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;

final class ClefNotationPresetMigrationTest extends TestCase {
	private function schemaTable(Table $table): object {
		if (interface_exists(\OCP\DB\Schema\ITable::class)) {
			return new \OC\DB\Schema\Table($table);
		}
		return $table;
	}

	public function testMigrationCreatesClefAndPresetTables(): void {
		$clefTable = new Table('oc_osm_clefs');
		$presetTable = new Table('oc_osm_notation_presets');
		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')->willReturn(false);
		$schema->expects($this->exactly(2))
			->method('createTable')
			->willReturnCallback(fn (string $name): object => $this->schemaTable(
				$name === 'osm_clefs' ? $clefTable : $presetTable,
			));
		$schema->method('getTable')
			->with('osm_clefs')
			->willReturn($this->schemaTable($clefTable));

		$migration = new Version002002000Date20261203000000();
		$this->assertSame($schema, $migration->changeSchema(
			$this->createMock(IOutput::class),
			static fn (): ISchemaWrapper => $schema,
			[],
		));

		foreach (['id', 'sign', 'line', 'octave', 'title'] as $column) {
			$this->assertTrue($clefTable->hasColumn($column), $column);
		}
		$this->assertInstanceOf(BigIntType::class, $clefTable->getColumn('id')->getType());
		$this->assertTrue($clefTable->getColumn('id')->getAutoincrement());
		$this->assertInstanceOf(StringType::class, $clefTable->getColumn('sign')->getType());
		$this->assertInstanceOf(IntegerType::class, $clefTable->getColumn('line')->getType());
		$this->assertFalse($clefTable->getColumn('line')->getNotnull());
		$this->assertSame(0, $clefTable->getColumn('octave')->getDefault());
		$this->assertFalse($clefTable->getColumn('title')->getNotnull());

		foreach ([
			'id',
			'clef_id',
			'transposition_diatonic',
			'transposition_chromatic',
			'transposition_octave',
			'title',
			'description',
		] as $column) {
			$this->assertTrue($presetTable->hasColumn($column), $column);
		}
		$this->assertInstanceOf(BigIntType::class, $presetTable->getColumn('clef_id')->getType());
		$this->assertTrue($presetTable->getColumn('clef_id')->getNotnull());
		$this->assertSame(0, $presetTable->getColumn('transposition_diatonic')->getDefault());
		$this->assertSame(0, $presetTable->getColumn('transposition_chromatic')->getDefault());
		$this->assertSame(0, $presetTable->getColumn('transposition_octave')->getDefault());
		$this->assertInstanceOf(StringType::class, $presetTable->getColumn('title')->getType());
		$this->assertInstanceOf(TextType::class, $presetTable->getColumn('description')->getType());
		$this->assertFalse($presetTable->getColumn('description')->getNotnull());
		$this->assertSame(['clef_id'], $presetTable->getForeignKeys()['fk_osm_np_clef']->getLocalColumns());
		$this->assertSame(['id'], $presetTable->getForeignKeys()['fk_osm_np_clef']->getForeignColumns());
		$this->assertSame('RESTRICT', $presetTable->getForeignKeys()['fk_osm_np_clef']->getOption('onDelete'));
		$this->assertTrue($presetTable->hasIndex('idx_osm_np_clef_id'));
	}

	public function testMigrationCanBeRepeated(): void {
		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')->willReturn(true);
		$schema->expects($this->never())->method('createTable');

		$migration = new Version002002000Date20261203000000();
		$this->assertSame($schema, $migration->changeSchema(
			$this->createMock(IOutput::class),
			static fn (): ISchemaWrapper => $schema,
			[],
		));
	}
}
