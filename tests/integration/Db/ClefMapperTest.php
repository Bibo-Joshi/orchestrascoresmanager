<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Db;

use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\ClefMapper;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;

/**
 * Integration tests for ClefMapper's notation lookups and reference checks.
 */
final class ClefMapperTest extends MapperTestCase {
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
	 * @param string $sign Clef sign
	 * @param int|null $line Clef line
	 * @param int $octave Clef octave
	 * @param string|null $title Clef title
	 * @return Clef Inserted clef
	 */
	private function createClef(string $sign, ?int $line, int $octave, ?string $title): Clef {
		return $this->clefMapper->insert(Clef::fromParams([
			'sign' => $sign,
			'line' => $line,
			'octave' => $octave,
			'title' => $title,
		]));
	}

	public function testFindAndFindAll(): void {
		$second = $this->createClef('F', 4, 0, null);
		$first = $this->createClef('G', 2, 0, null);

		$this->assertSame($first->getId(), $this->clefMapper->find($first->getId())->getId());
		$this->assertSame(
			[$second->getId(), $first->getId()],
			array_map(static fn (Clef $clef): int => $clef->getId(), $this->clefMapper->findAll()),
		);
	}

	public function testFindByNotationMatchesNullableFieldsExactly(): void {
		$untitled = $this->createClef('percussion', null, 0, null);
		$titled = $this->createClef('percussion', null, 0, 'Drum kit');
		$lined = $this->createClef('G', 2, 0, null);

		$this->assertSame($untitled->getId(), $this->clefMapper->findByNotation('percussion', null, 0, null)?->getId());
		$this->assertSame($titled->getId(), $this->clefMapper->findByNotation('percussion', null, 0, 'Drum kit')?->getId());
		$this->assertSame($lined->getId(), $this->clefMapper->findByNotation('G', 2, 0, null)?->getId());
		$this->assertNull($this->clefMapper->findByNotation('percussion', 1, 0, null));
		$this->assertNull($this->clefMapper->findByNotation('percussion', null, 0, 'Other'));
	}

	public function testIsInUseReflectsPresetReferences(): void {
		$clef = $this->createClef('F', 4, 0, null);
		$this->assertFalse($this->clefMapper->isInUse($clef->getId()));

		$preset = new NotationPreset();
		$preset->setClefId($clef->getId());
		$preset->setTitle('Bassoon');
		$this->presetMapper->insert($preset);

		$this->assertTrue($this->clefMapper->isInUse($clef->getId()));
	}
}
