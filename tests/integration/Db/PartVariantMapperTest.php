<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Db;

use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\ClefMapper;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Db\PartMapper;
use OCA\OrchestraScoresManager\Db\PartVariant;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Db\Score;
use OCA\OrchestraScoresManager\Db\ScoreBookScoreLinkMapper;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Db\ScoreTagLinkMapper;
use OCA\OrchestraScoresManager\Db\TagMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\DB\Exception;

final class PartVariantMapperTest extends MapperTestCase {
	private PartVariantMapper $mapper;
	private PartMapper $partMapper;
	private ClefMapper $clefMapper;
	private NotationPresetMapper $presetMapper;
	private ScoreMapper $scoreMapper;

	protected function setUp(): void {
		parent::setUp();
		$this->mapper = new PartVariantMapper($this->db);
		$this->partMapper = new PartMapper($this->db);
		$this->presetMapper = new NotationPresetMapper($this->db);
		$this->clefMapper = new ClefMapper($this->db, $this->presetMapper, $this->mapper);
		$this->scoreMapper = new ScoreMapper(
			$this->db,
			new ScoreTagLinkMapper($this->db),
			new TagMapper($this->db),
			new ScoreBookScoreLinkMapper($this->db),
		);
	}

	public function testFindByPartIdDeleteByPartAndClefReferenceQuery(): void {
		$score = $this->createScore('Score');
		$part = $this->createPart($score->getId(), 'Flute');
		$clef = $this->createClef();
		$variant = $this->createVariant($part->getId(), $clef->getId());
		$this->createVariant($part->getId(), $clef->getId());

		$this->assertSame($variant->getId(), $this->mapper->find($variant->getId())->getId());
		$this->assertCount(2, $this->mapper->findByPartId($part->getId()));
		$this->assertTrue($this->mapper->existsByClefId($clef->getId()));
		$this->assertTrue($this->clefMapper->isInUse($clef->getId()));
		$this->mapper->deleteByPartId($part->getId());
		$this->assertSame([], $this->mapper->findByPartId($part->getId()));
		$this->assertFalse($this->mapper->existsByClefId($clef->getId()));
		$this->assertFalse($this->clefMapper->isInUse($clef->getId()));
	}

	public function testDeleteByScoreIdUsesPartSubquery(): void {
		$firstScore = $this->createScore('First');
		$secondScore = $this->createScore('Second');
		$firstPart = $this->createPart($firstScore->getId(), 'Flute');
		$secondPart = $this->createPart($secondScore->getId(), 'Oboe');
		$clef = $this->createClef();
		$this->createVariant($firstPart->getId(), $clef->getId());
		$otherVariant = $this->createVariant($secondPart->getId(), $clef->getId());

		$this->mapper->deleteByScoreId($firstScore->getId());
		$this->assertSame([], $this->mapper->findByPartId($firstPart->getId()));
		$this->assertSame([$otherVariant->getId()], array_map(
			static fn (PartVariant $variant): int => $variant->getId(),
			$this->mapper->findByPartId($secondPart->getId()),
		));
	}

	public function testFindByScoreIdReturnsOnlyVariantsFromThatScore(): void {
		$score = $this->createScore('First');
		$otherScore = $this->createScore('Second');
		$part = $this->createPart($score->getId(), 'Flute');
		$this->createPart($score->getId(), 'Oboe');
		$otherPart = $this->createPart($otherScore->getId(), 'Bassoon');
		$clef = $this->createClef();
		$expected = $this->createVariant($part->getId(), $clef->getId());
		$this->createVariant($otherPart->getId(), $clef->getId());

		$this->assertSame(
			[$expected->getId()],
			array_map(static fn (PartVariant $variant): int => $variant->getId(), $this->mapper->findByScoreId($score->getId())),
		);
	}

	public function testUnlinkNotationPresetBeforeDeletion(): void {
		$score = $this->createScore('Score');
		$part = $this->createPart($score->getId(), 'Flute');
		$clef = $this->createClef();
		$preset = $this->createPreset($clef->getId(), 0);
		$variant = $this->createVariant($part->getId(), $clef->getId(), $preset->getId());

		$this->mapper->unlinkNotationPreset($preset->getId());
		$this->assertNull($this->mapper->find($variant->getId())->getNotationPresetId());
	}

	public function testUnlinkMismatchingVariantsOnly(): void {
		$score = $this->createScore('Score');
		$part = $this->createPart($score->getId(), 'Flute');
		$clef = $this->createClef();
		$preset = $this->createPreset($clef->getId(), 1);
		$matching = $this->createVariant($part->getId(), $clef->getId(), $preset->getId(), 1);
		$mismatching = $this->createVariant($part->getId(), $clef->getId(), $preset->getId(), 0);

		$this->mapper->unlinkMismatchingForPreset($preset);
		$this->assertSame($preset->getId(), $this->mapper->find($matching->getId())->getNotationPresetId());
		$this->assertNull($this->mapper->find($mismatching->getId())->getNotationPresetId());
	}

	public function testPresetDeletionSetsVariantLinkNull(): void {
		$score = $this->createScore('Score');
		$part = $this->createPart($score->getId(), 'Flute');
		$clef = $this->createClef();
		$preset = $this->createPreset($clef->getId(), 0);
		$variant = $this->createVariant($part->getId(), $clef->getId(), $preset->getId());

		$this->presetMapper->delete($preset);

		$this->assertNull($this->mapper->find($variant->getId())->getNotationPresetId());
	}

	public function testRestrictPreventsDeletingReferencedClef(): void {
		$score = $this->createScore('Score');
		$part = $this->createPart($score->getId(), 'Flute');
		$clef = $this->createClef();
		$this->createVariant($part->getId(), $clef->getId());

		$this->expectException(Exception::class);
		$this->clefMapper->delete($clef);
	}

	public function testDeletingScoreCascadesPartsAndVariantsButPreservesClefsAndPresets(): void {
		$score = $this->createScore('Score');
		$part = $this->createPart($score->getId(), 'Flute');
		$clef = $this->createClef();
		$preset = $this->createPreset($clef->getId(), 0);
		$variant = $this->createVariant($part->getId(), $clef->getId(), $preset->getId());

		$this->scoreMapper->delete($score);

		$this->assertSame([], $this->partMapper->findByScoreId($score->getId()));
		try {
			$this->mapper->find($variant->getId());
			$this->fail('The score cascade should remove variants');
		} catch (DoesNotExistException) {
			$this->assertSame($clef->getId(), $this->clefMapper->find($clef->getId())->getId());
			$this->assertSame($preset->getId(), $this->presetMapper->find($preset->getId())->getId());
		}
	}

	private function createScore(string $title): Score {
		$score = new Score();
		$score->setTitle($title);
		return $this->scoreMapper->insert($score);
	}

	private function createPart(int $scoreId, string $title): Part {
		$part = new Part();
		$part->setScoreId($scoreId);
		$part->setTitle($title);
		return $this->partMapper->insert($part);
	}

	private function createClef(): Clef {
		return $this->clefMapper->insert(Clef::fromParams([
			'sign' => 'G',
			'line' => 2,
			'octave' => 0,
			'title' => null,
		]));
	}

	private function createPreset(int $clefId, int $diatonic): NotationPreset {
		return $this->presetMapper->insert(NotationPreset::fromParams([
			'clefId' => $clefId,
			'transpositionDiatonic' => $diatonic,
			'transpositionChromatic' => 0,
			'transpositionOctave' => 0,
			'title' => 'Preset',
			'description' => null,
		]));
	}

	private function createVariant(int $partId, int $clefId, ?int $presetId = null, int $diatonic = 0): PartVariant {
		return $this->mapper->insert(PartVariant::fromParams([
			'partId' => $partId,
			'clefId' => $clefId,
			'transpositionDiatonic' => $diatonic,
			'transpositionChromatic' => 0,
			'transpositionOctave' => 0,
			'notationPresetId' => $presetId,
			'description' => null,
		]));
	}
}
