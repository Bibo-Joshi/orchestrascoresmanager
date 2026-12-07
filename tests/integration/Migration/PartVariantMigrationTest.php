<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Migration;

use Doctrine\DBAL\Schema\Table;
use OCA\OrchestraScoresManager\Migration\Version002002001Date20261203000001;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PartVariantMigrationTest extends TestCase {
	private function tableWithId(string $name): Table {
		$table = new Table($name);
		$table->addColumn('id', \OCP\DB\Types::BIGINT, ['notnull' => true]);
		$table->setPrimaryKey(['id']);
		return $table;
	}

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
	public function testMigrationCreatesOnlyMissingTables(bool $hasParts, bool $hasVariants): void {
		$tables = [
			'osm_scores' => $this->tableWithId('oc_osm_scores'),
			'osm_parts' => $hasParts ? $this->tableWithId('oc_osm_parts') : new Table('oc_osm_parts'),
			'osm_part_variants' => new Table('oc_osm_part_variants'),
			'osm_clefs' => $this->tableWithId('oc_osm_clefs'),
			'osm_notation_presets' => $this->tableWithId('oc_osm_notation_presets'),
		];
		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')->willReturnCallback(static fn (string $name): bool => match ($name) {
			'osm_parts' => $hasParts,
			'osm_part_variants' => $hasVariants,
		});
		$created = [];
		$schema->expects($this->exactly((int)!$hasParts + (int)!$hasVariants))
			->method('createTable')
			->willReturnCallback(function (string $name) use ($tables, &$created): object {
				$created[] = $name;
				return $this->schemaTable($tables[$name]);
			});
		$schema->method('getTable')->willReturnCallback(
			fn (string $name): object => $this->schemaTable($tables[$name]),
		);

		$migration = new Version002002001Date20261203000001();
		$this->assertSame($schema, $migration->changeSchema(
			$this->createMock(IOutput::class),
			static fn (): ISchemaWrapper => $schema,
			[],
		));
		$expected = [];
		if (!$hasParts) {
			$expected[] = 'osm_parts';
		}
		if (!$hasVariants) {
			$expected[] = 'osm_part_variants';
		}
		$this->assertSame($expected, $created);

		if (!$hasParts) {
			$parts = $tables['osm_parts'];
			foreach (['id', 'score_id', 'title', 'description'] as $column) {
				$this->assertTrue($parts->hasColumn($column));
			}
			$this->assertTrue($parts->getColumn('id')->getAutoincrement());
			$this->assertFalse($parts->getColumn('description')->getNotnull());
			$this->assertSame('CASCADE', $parts->getForeignKeys()['fk_osm_parts_sc']->getOption('onDelete'));
			$this->assertTrue($parts->hasIndex('idx_osm_parts_sc_id'));
		}
		if (!$hasVariants) {
			$variants = $tables['osm_part_variants'];
			foreach (['id', 'part_id', 'clef_id', 'transposition_diatonic', 'transposition_chromatic', 'transposition_octave', 'notation_preset_id', 'description'] as $column) {
				$this->assertTrue($variants->hasColumn($column));
			}
			foreach (['transposition_diatonic', 'transposition_chromatic', 'transposition_octave'] as $column) {
				$this->assertSame(0, $variants->getColumn($column)->getDefault());
			}
			$this->assertFalse($variants->getColumn('notation_preset_id')->getNotnull());
			$this->assertFalse($variants->getColumn('description')->getNotnull());
			foreach (['fk_osm_pv_part' => 'CASCADE', 'fk_osm_pv_clef' => 'RESTRICT', 'fk_osm_pv_np' => 'SET NULL'] as $key => $action) {
				$this->assertSame($action, $variants->getForeignKeys()[$key]->getOption('onDelete'));
			}
			foreach (['idx_osm_pv_part_id', 'idx_osm_pv_clef_id', 'idx_osm_pv_np_id'] as $index) {
				$this->assertTrue($variants->hasIndex($index));
			}
		}
	}
}
