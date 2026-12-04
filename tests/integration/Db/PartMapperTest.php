<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Db;

use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Db\PartMapper;
use OCA\OrchestraScoresManager\Db\Score;
use OCA\OrchestraScoresManager\Db\ScoreBookScoreLinkMapper;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Db\ScoreTagLinkMapper;
use OCA\OrchestraScoresManager\Db\TagMapper;
use OCP\AppFramework\Db\DoesNotExistException;

final class PartMapperTest extends MapperTestCase {
	private PartMapper $mapper;
	private ScoreMapper $scoreMapper;

	protected function setUp(): void {
		parent::setUp();
		$this->mapper = new PartMapper($this->db);
		$this->scoreMapper = new ScoreMapper(
			$this->db,
			new ScoreTagLinkMapper($this->db),
			new TagMapper($this->db),
			new ScoreBookScoreLinkMapper($this->db),
		);
	}

	public function testFindByScoreIdAndDeleteByScoreId(): void {
		$firstScore = $this->createScore('First');
		$secondScore = $this->createScore('Second');
		$first = $this->createPart($firstScore->getId(), 'Flute');
		$second = $this->createPart($firstScore->getId(), 'Oboe');
		$other = $this->createPart($secondScore->getId(), 'Bassoon');

		$this->assertSame(
			[$first->getId(), $second->getId()],
			array_map(static fn (Part $part): int => $part->getId(), $this->mapper->findByScoreId($firstScore->getId())),
		);
		$this->assertSame(2, $this->mapper->deleteByScoreId($firstScore->getId()));
		$this->assertSame([], $this->mapper->findByScoreId($firstScore->getId()));
		$this->assertSame([$other->getId()], array_map(static fn (Part $part): int => $part->getId(), $this->mapper->findByScoreId($secondScore->getId())));
	}

	public function testFindMissingPartThrows(): void {
		$this->expectException(DoesNotExistException::class);
		$this->mapper->find(999999);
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
		return $this->mapper->insert($part);
	}
}
