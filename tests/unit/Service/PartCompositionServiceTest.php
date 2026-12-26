<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Service\PartCompositionService;
use OCA\OrchestraScoresManager\Service\PartService;
use OCA\OrchestraScoresManager\Service\PartVariantService;
use OCP\IDBConnection;
use PHPUnit\Framework\TestCase;

final class PartCompositionServiceTest extends TestCase {
	public function testCreateForScoreCommitsPartAndVariantsTogether(): void {
		$partService = $this->createMock(PartService::class);
		$variantService = $this->createMock(PartVariantService::class);
		$db = $this->createMock(IDBConnection::class);
		$part = ['id' => 9, 'scoreId' => 4, 'title' => 'Flute', 'description' => null];
		$variant = ['id' => 10, 'partId' => 9, 'clefId' => 2, 'transposition' => ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'notationPresetId' => null, 'description' => null];
		$partService->expects(self::once())->method('createPart')->with(4, 'Flute', null)->willReturn($part);
		$variantService->expects(self::once())->method('createPartVariantInTransaction')
			->with(9, null, ['id' => 2], ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], null)
			->willReturn($variant);
		$db->expects(self::once())->method('beginTransaction');
		$db->expects(self::once())->method('commit');
		$db->expects(self::never())->method('rollBack');
		$service = new PartCompositionService($partService, $variantService, $db);

		$result = $service->createForScore(4, 'Flute', null, [[
			'clef' => ['id' => 2],
			'transposition' => ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0],
		]]);

		self::assertSame(['part' => $part, 'variants' => [$variant]], $result);
	}

	public function testCreateForScoreRollsBackWhenVariantCreationFails(): void {
		$partService = $this->createMock(PartService::class);
		$variantService = $this->createMock(PartVariantService::class);
		$db = $this->createMock(IDBConnection::class);
		$partService->method('createPart')->willReturn(['id' => 9, 'scoreId' => 4, 'title' => 'Flute', 'description' => null]);
		$variantService->method('createPartVariantInTransaction')->willThrowException(new InvalidArgumentException('invalid notation'));
		$db->expects(self::once())->method('beginTransaction');
		$db->expects(self::never())->method('commit');
		$db->expects(self::once())->method('rollBack');
		$service = new PartCompositionService($partService, $variantService, $db);

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('invalid notation');
		$service->createForScore(4, 'Flute', null, [['notationPresetId' => 12]]);
	}
}
