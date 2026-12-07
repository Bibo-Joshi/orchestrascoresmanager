<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Db;

use OCA\OrchestraScoresManager\Db\ConductorsScore;
use OCA\OrchestraScoresManager\Db\ConductorsScoreMapper;
use OCA\OrchestraScoresManager\Db\Score;
use OCA\OrchestraScoresManager\Db\ScoreBookScoreLinkMapper;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Db\ScoreTagLinkMapper;
use OCA\OrchestraScoresManager\Db\TagMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\DB\Exception;

final class ConductorsScoreMapperTest extends MapperTestCase {
	private ConductorsScoreMapper $mapper;
	private ScoreMapper $scoreMapper;

	protected function setUp(): void {
		parent::setUp();
		$this->mapper = new ConductorsScoreMapper($this->db);
		$this->scoreMapper = new ScoreMapper(
			$this->db,
			new ScoreTagLinkMapper($this->db),
			new TagMapper($this->db),
			new ScoreBookScoreLinkMapper($this->db),
		);
	}

	public function testFindByScoreIdAndType(): void {
		$score = $this->createScore();
		$full = $this->createConductorsScore($score->getId(), 'full');
		$this->createConductorsScore($score->getId(), 'condensed');

		$this->assertSame($full->getId(), $this->mapper->findByScoreIdAndType($score->getId(), 'full')?->getId());
		$this->assertNull($this->mapper->findByScoreIdAndType($score->getId(), 'missing'));
	}

	public function testFindByScoreIdReturnsOnlyMatchingRows(): void {
		$scoreA = $this->createScore();
		$scoreB = $this->createScore();
		$first = $this->createConductorsScore($scoreA->getId(), 'full');
		$second = $this->createConductorsScore($scoreA->getId(), 'condensed');
		$this->createConductorsScore($scoreB->getId(), 'full');

		$this->assertSame([$first->getId(), $second->getId()], array_map(
			static fn (ConductorsScore $entity): int => $entity->getId(),
			$this->mapper->findByScoreId($scoreA->getId()),
		));
	}

	public function testOneOfEachVariantCanExistForOneScore(): void {
		$score = $this->createScore();
		$this->createConductorsScore($score->getId(), 'full');
		$this->createConductorsScore($score->getId(), 'condensed');

		$this->assertCount(2, $this->mapper->findByScoreId($score->getId()));
	}

	public function testDuplicateVariantTypeIsRejected(): void {
		$score = $this->createScore();
		$this->createConductorsScore($score->getId(), 'full');

		$this->expectException(Exception::class);
		$this->createConductorsScore($score->getId(), 'full');
	}

	public function testDeleteByScoreIdOnlyDeletesMatchingRows(): void {
		$scoreA = $this->createScore();
		$scoreB = $this->createScore();
		$this->createConductorsScore($scoreA->getId(), 'full');
		$this->createConductorsScore($scoreA->getId(), 'condensed');
		$other = $this->createConductorsScore($scoreB->getId(), 'full');

		$this->mapper->deleteByScoreId($scoreA->getId());

		$this->assertSame([], $this->mapper->findByScoreId($scoreA->getId()));
		$this->assertSame($other->getId(), $this->mapper->findByScoreId($scoreB->getId())[0]->getId());
	}

	public function testScoreDeletionCascadesToConductorsScores(): void {
		$score = $this->createScore();
		$this->createConductorsScore($score->getId(), 'full');
		$this->createConductorsScore($score->getId(), 'condensed');

		$this->scoreMapper->delete($score);

		$this->assertSame([], $this->mapper->findByScoreId($score->getId()));
	}

	public function testFindThrowsWhenMissing(): void {
		$this->expectException(DoesNotExistException::class);
		$this->mapper->find(999999);
	}

	private function createScore(): Score {
		$score = new Score();
		$score->setTitle('Test Score');
		return $this->scoreMapper->insert($score);
	}

	private function createConductorsScore(int $scoreId, string $type): ConductorsScore {
		$entity = new ConductorsScore();
		$entity->setScoreId($scoreId);
		$entity->setType($type);
		return $this->mapper->insert($entity);
	}
}
