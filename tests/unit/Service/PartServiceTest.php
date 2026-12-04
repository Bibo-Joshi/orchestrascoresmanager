<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Db\PartMapper;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Policy\PartPolicy;
use OCA\OrchestraScoresManager\Service\AuthorizationService;
use OCA\OrchestraScoresManager\Service\PartService;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IDBConnection;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PartServiceTest extends TestCase {
	private PartMapper $partMapper;
	private PartVariantMapper $variantMapper;
	private ScoreMapper $scoreMapper;
	private IDBConnection $db;
	private AuthorizationService $authorization;
	private PartService $service;

	protected function setUp(): void {
		parent::setUp();
		$this->partMapper = $this->createMock(PartMapper::class);
		$this->variantMapper = $this->createMock(PartVariantMapper::class);
		$this->scoreMapper = $this->createMock(ScoreMapper::class);
		$this->db = $this->createMock(IDBConnection::class);
		$this->authorization = $this->createMock(AuthorizationService::class);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $message, array $parameters = []): string => vsprintf($message, $parameters));
		$this->service = new PartService(
			$this->partMapper,
			$this->variantMapper,
			$this->scoreMapper,
			$this->db,
			$this->authorization,
			$this->createMock(PartPolicy::class),
			$l10n,
		);
	}

	public function testCreateNormalizesAndSerializesPart(): void {
		$this->scoreMapper->expects($this->once())->method('find')->with(6);
		$this->partMapper->expects($this->once())->method('insert')
			->with($this->callback(static fn (Part $part): bool => $part->getScoreId() === 6
				&& $part->getTitle() === 'Flute'
				&& $part->getDescription() === null))
			->willReturnCallback(static function (Part $part): Part {
				$part->setId(3);
				return $part;
			});

		$this->assertSame([
			'id' => 3,
			'scoreId' => 6,
			'title' => 'Flute',
			'description' => null,
		], $this->service->createPart(6, ' Flute ', '  '));
	}

	public function testCreateRejectsMissingScore(): void {
		$this->scoreMapper->method('find')->willThrowException(new DoesNotExistException('missing'));
		$this->partMapper->expects($this->never())->method('insert');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Score not found');
		$this->service->createPart(91, 'Flute');
	}

	public function testCreateRejectsEmptyAndOverlongTitles(): void {
		$this->scoreMapper->expects($this->never())->method('find');
		$this->partMapper->expects($this->never())->method('insert');

		try {
			$this->service->createPart(1, '  ');
			$this->fail('Empty title should be rejected');
		} catch (InvalidArgumentException $e) {
			$this->assertSame('Part title is required', $e->getMessage());
		}

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Part title must not be longer than 160 characters');
		$this->service->createPart(1, str_repeat('x', 161));
	}

	public function testFindAndGetParts(): void {
		$part = Part::fromParams(['scoreId' => 4, 'title' => 'Oboe', 'description' => null]);
		$part->setId(2);
		$this->partMapper->expects($this->exactly(2))->method('find')->with(2)->willReturn($part);
		$this->assertSame($part, $this->service->findPartEntity(2));
		$this->assertSame($part->jsonSerialize(), $this->service->getPartById(2));
	}

	public function testFindTranslatesMissingPart(): void {
		$this->partMapper->method('find')->willThrowException(new DoesNotExistException('missing'));

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Part not found');
		$this->service->findPartEntity(91);
	}

	public function testGetPartsForScoreChecksParentAndSerializesRows(): void {
		$part = Part::fromParams(['scoreId' => 4, 'title' => 'Oboe', 'description' => null]);
		$part->setId(2);
		$this->scoreMapper->expects($this->once())->method('find')->with(4);
		$this->partMapper->expects($this->once())->method('findByScoreId')->with(4)->willReturn([$part]);

		$this->assertSame([$part->jsonSerialize()], $this->service->getPartsForScore(4));
	}

	public function testUpdateReturnsCompletePartAndDoesNotChangeParent(): void {
		$part = Part::fromParams(['scoreId' => 4, 'title' => 'Oboe', 'description' => 'Old']);
		$part->setId(2);
		$this->partMapper->expects($this->once())->method('update')->willReturnArgument(0);

		$result = $this->service->updatePart($part, ' English horn ', '  ');

		$this->assertSame([
			'id' => 2,
			'scoreId' => 4,
			'title' => 'English horn',
			'description' => null,
		], $result);
	}

	public function testDeleteRemovesVariantsThenPartInTransaction(): void {
		$part = new Part();
		$part->setId(4);
		$this->partMapper->expects($this->once())->method('find')->with(4)->willReturn($part);
		$this->variantMapper->expects($this->once())->method('deleteByPartId')->with(4);
		$this->partMapper->expects($this->once())->method('delete')->with($part);
		$this->db->expects($this->once())->method('beginTransaction');
		$this->db->expects($this->once())->method('commit');

		$this->service->deletePart(4);
	}

	public function testDeleteRollsBackIfVariantDeletionFails(): void {
		$part = new Part();
		$part->setId(4);
		$this->partMapper->method('find')->willReturn($part);
		$this->variantMapper->method('deleteByPartId')->willThrowException(new RuntimeException('failure'));
		$this->partMapper->expects($this->never())->method('delete');
		$this->db->expects($this->once())->method('rollBack');
		$this->db->expects($this->never())->method('commit');

		$this->expectException(RuntimeException::class);
		$this->service->deletePart(4);
	}
}
