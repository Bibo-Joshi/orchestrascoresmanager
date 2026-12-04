<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Db;

use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\ClefMapper;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCP\DB\Exception;

/**
 * Integration tests for NotationPresetMapper and its foreign key.
 */
final class NotationPresetMapperTest extends MapperTestCase {
	private ClefMapper $clefMapper;
	private NotationPresetMapper $presetMapper;

	protected function setUp(): void {
		parent::setUp();
		$this->presetMapper = new NotationPresetMapper($this->db);
		$this->clefMapper = new ClefMapper($this->db, $this->presetMapper, new PartVariantMapper($this->db));
	}

	/**
	 * Insert a clef for a mapper test.
	 *
	 * @return Clef Inserted clef
	 */
	private function createClef(): Clef {
		$clef = Clef::fromParams(['sign' => 'G', 'line' => 2, 'octave' => 0, 'title' => null]);
		return $this->clefMapper->insert($clef);
	}

	/**
	 * Insert a preset for a clef with the requested transposition.
	 *
	 * @param int $clefId Clef ID
	 * @param int $diatonic Diatonic transposition
	 * @param int $chromatic Chromatic transposition
	 * @param int $octave Octave transposition
	 * @return NotationPreset Inserted preset
	 */
	private function createPreset(int $clefId, int $diatonic, int $chromatic, int $octave): NotationPreset {
		$preset = NotationPreset::fromParams([
			'clefId' => $clefId,
			'transpositionDiatonic' => $diatonic,
			'transpositionChromatic' => $chromatic,
			'transpositionOctave' => $octave,
			'title' => 'Preset',
			'description' => null,
		]);
		return $this->presetMapper->insert($preset);
	}

	public function testFindByClefAndTranspositionMatchesEveryValue(): void {
		$clef = $this->createClef();
		$matching = $this->createPreset($clef->getId(), -2, -3, 1);
		$this->createPreset($clef->getId(), -2, 0, 1);

		$found = $this->presetMapper->findByClefAndTransposition($clef->getId(), -2, -3, 1);

		$this->assertCount(1, $found);
		$this->assertSame($matching->getId(), $found[0]->getId());
	}

	public function testFindAndFindAll(): void {
		$clef = $this->createClef();
		$second = $this->createPreset($clef->getId(), 1, 0, 0);
		$first = $this->createPreset($clef->getId(), 0, 0, 0);

		$this->assertSame($first->getId(), $this->presetMapper->find($first->getId())->getId());
		$this->assertSame(
			[$second->getId(), $first->getId()],
			array_map(static fn (NotationPreset $preset): int => $preset->getId(), $this->presetMapper->findAll()),
		);
	}

	public function testFindByClefIdAndExistsByClefId(): void {
		$clef = $this->createClef();
		$this->assertSame([], $this->presetMapper->findByClefId($clef->getId()));
		$this->assertFalse($this->presetMapper->existsByClefId($clef->getId()));

		$preset = $this->createPreset($clef->getId(), 0, 0, 0);

		$this->assertSame([$preset->getId()], array_map(static fn (NotationPreset $row): int => $row->getId(), $this->presetMapper->findByClefId($clef->getId())));
		$this->assertTrue($this->presetMapper->existsByClefId($clef->getId()));
	}

	public function testForeignKeyRejectsUnknownClef(): void {
		$preset = new NotationPreset();
		$preset->setClefId(999999);
		$preset->setTitle('Invalid reference');

		$this->expectException(Exception::class);
		$this->presetMapper->insert($preset);
	}

	public function testRestrictPreventsDeletingReferencedClef(): void {
		$clef = $this->createClef();
		$this->createPreset($clef->getId(), 0, 0, 0);

		$this->expectException(Exception::class);
		$this->clefMapper->delete($clef);
	}
}
