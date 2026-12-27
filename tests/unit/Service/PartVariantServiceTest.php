<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Db\PartVariant;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Policy\PartVariantPolicy;
use OCA\OrchestraScoresManager\Service\AuthorizationService;
use OCA\OrchestraScoresManager\Service\ClefService;
use OCA\OrchestraScoresManager\Service\NotationPresetService;
use OCA\OrchestraScoresManager\Service\PartService;
use OCA\OrchestraScoresManager\Service\PartVariantService;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IDBConnection;
use OCP\IL10N;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class PartVariantServiceTest extends TestCase {
	private PartVariantMapper $mapper;
	private PartService $partService;
	private NotationPresetMapper $presetMapper;
	private ClefService $clefService;
	private NotationPresetService $presetService;
	private PartVariantService $service;

	protected function setUp(): void {
		parent::setUp();
		$this->mapper = $this->createMock(PartVariantMapper::class);
		$this->partService = $this->createMock(PartService::class);
		$this->presetMapper = $this->createMock(NotationPresetMapper::class);
		$this->clefService = $this->createMock(ClefService::class);
		$this->presetService = $this->createMock(NotationPresetService::class);
		$authorization = $this->createMock(AuthorizationService::class);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $message, array $parameters = []): string => vsprintf($message, $parameters));
		$this->service = new PartVariantService(
			$this->mapper,
			$this->partService,
			$this->presetMapper,
			$this->clefService,
			$this->presetService,
			$authorization,
			$this->createMock(PartVariantPolicy::class),
			$this->createMock(IDBConnection::class),
			$l10n,
		);
		$part = new Part();
		$part->setId(5);
		$this->partService->method('findPartEntity')->willReturn($part);
	}

	public function testCreateFromPresetCopiesNotationFields(): void {
		$preset = $this->preset(12, 8, -2, -3, 1);
		$this->presetService->expects($this->once())->method('findNotationPresetEntity')->with(12)->willReturn($preset);
		$this->mapper->expects($this->once())->method('insert')
			->with($this->callback(static fn (PartVariant $variant): bool => $variant->getPartId() === 5
				&& $variant->getClefId() === 8
				&& $variant->getTranspositionDiatonic() === -2
				&& $variant->getTranspositionChromatic() === -3
				&& $variant->getTranspositionOctave() === 1
				&& $variant->getNotationPresetId() === 12
				&& $variant->getDescription() === 'Clarinet'))
			->willReturnCallback(static function (PartVariant $variant): PartVariant {
				$variant->setId(3);
				return $variant;
			});

		$result = $this->service->createPartVariant(5, 12, description: ' Clarinet ');

		$this->assertSame(12, $result['notationPresetId']);
		$this->assertSame(['diatonic' => -2, 'chromatic' => -3, 'octave' => 1], $result['transposition']);
	}

	public function testCreateReportsMissingPreset(): void {
		$this->presetService->method('findNotationPresetEntity')->willThrowException(new InvalidArgumentException('missing'));

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Notation preset not found');
		$this->service->createPartVariant(5, 999);
	}

	#[DataProvider('matchCountProvider')]
	public function testCreateExplicitNotationLinksOnlyOneMatchingPreset(int $matchCount, ?int $expectedPresetId): void {
		$clef = new Clef();
		$clef->setId(8);
		$this->clefService->expects($this->once())->method('resolveClef')->with(['sign' => 'F', 'line' => 4])->willReturn($clef);
		$this->presetMapper->expects($this->once())->method('findByClefAndTransposition')
			->with(8, 0, 0, 0)
			->willReturn($this->matchingPresets($matchCount, 8));
		$this->mapper->expects($this->once())->method('insert')->willReturnArgument(0);

		$result = $this->service->createPartVariant(5, null, ['sign' => 'F', 'line' => 4], ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0]);

		$this->assertSame($expectedPresetId, $result['notationPresetId']);
	}

	public static function matchCountProvider(): array {
		return [
			'no match' => [0, null],
			'one match' => [1, 21],
			'ambiguous' => [2, null],
		];
	}

	public function testCreateSupportsNewClefWithNoMatchingPreset(): void {
		$clef = new Clef();
		$clef->setId(9);
		$this->clefService->expects($this->once())->method('resolveClef')->with(['sign' => 'percussion'])->willReturn($clef);
		$this->presetMapper->expects($this->once())->method('findByClefAndTransposition')->willReturn([]);
		$this->mapper->expects($this->once())->method('insert')->willReturnArgument(0);

		$result = $this->service->createPartVariant(5, clef: ['sign' => 'percussion'], transposition: ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0]);

		$this->assertSame(9, $result['clefId']);
		$this->assertNull($result['notationPresetId']);
	}

	public function testCreateRejectsMissingOrConflictingNotationInput(): void {
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Provide a part variant or both a clef and transposition');
		$this->service->createPartVariant(5);
	}

	public function testCreateRejectsPresetMixedWithExplicitNotation(): void {
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Use either a notation preset');
		$this->service->createPartVariant(5, 12, ['id' => 8]);
	}

	public function testCreateRejectsMalformedTransposition(): void {
		$clef = new Clef();
		$clef->setId(8);
		$this->clefService->method('resolveClef')->willReturn($clef);
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Transposition values must be integers');
		$this->service->createPartVariant(5, clef: ['id' => 8], transposition: ['diatonic' => '0', 'chromatic' => 0, 'octave' => 0]);
	}

	public function testCreateRejectsIncompleteTransposition(): void {
		$clef = new Clef();
		$clef->setId(8);
		$this->clefService->method('resolveClef')->willReturn($clef);

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Transposition must contain diatonic, chromatic, and octave values');
		$this->service->createPartVariant(5, clef: ['id' => 8], transposition: ['diatonic' => 0, 'chromatic' => 0]);
	}

	public function testUpdateCanChangeClefAndClearStalePresetLink(): void {
		$variant = $this->variant(8, 2, 4, 0, 0, 0);
		$clef = new Clef();
		$clef->setId(9);
		$this->clefService->expects($this->once())->method('resolveClef')->with(['id' => 9])->willReturn($clef);
		$this->presetMapper->expects($this->once())->method('findByClefAndTransposition')
			->with(9, 0, 0, 0)->willReturn([]);
		$this->mapper->expects($this->once())->method('update')->willReturnArgument(0);

		$result = $this->service->updatePartVariant($variant, clef: ['id' => 9]);

		$this->assertSame(9, $result['clefId']);
		$this->assertNull($result['notationPresetId']);
	}

	public function testUpdatePreservesItsMatchingPresetAmongAmbiguousMatches(): void {
		$variant = $this->variant(8, 2, 4, 0, 0, 22);
		$this->presetMapper->expects($this->once())->method('findByClefAndTransposition')
			->with(4, 1, 0, 0)->willReturn($this->matchingPresets(2, 4, [22, 23]));
		$this->mapper->expects($this->once())->method('update')->willReturnArgument(0);

		$result = $this->service->updatePartVariant($variant, transposition: ['diatonic' => 1, 'chromatic' => 0, 'octave' => 0]);

		$this->assertSame(22, $result['notationPresetId']);
	}

	public function testUpdateFromPresetReplacesNotationFields(): void {
		$variant = $this->variant(8, 2, 4, 0, 0, null);
		$preset = $this->preset(25, 9, -1, -2, 1);
		$this->presetService->expects($this->once())->method('findNotationPresetEntity')->with(25)->willReturn($preset);
		$this->mapper->expects($this->once())->method('update')->willReturnArgument(0);

		$result = $this->service->updatePartVariant($variant, 25);

		$this->assertSame(9, $result['clefId']);
		$this->assertSame(['diatonic' => -1, 'chromatic' => -2, 'octave' => 1], $result['transposition']);
		$this->assertSame(25, $result['notationPresetId']);
	}

	public function testUpdateResolvesNewClefAndTranspositionTogether(): void {
		$variant = $this->variant(8, 2, 4, 0, 0, null);
		$clef = new Clef();
		$clef->setId(9);
		$this->clefService->expects($this->once())->method('resolveClef')->with(['sign' => 'F', 'line' => 4])->willReturn($clef);
		$this->presetMapper->expects($this->once())->method('findByClefAndTransposition')
			->with(9, -1, -2, 1)->willReturn($this->matchingPresets(1, 9));
		$this->mapper->expects($this->once())->method('update')->willReturnArgument(0);

		$result = $this->service->updatePartVariant(
			$variant,
			clef: ['sign' => 'F', 'line' => 4],
			transposition: ['diatonic' => -1, 'chromatic' => -2, 'octave' => 1],
		);

		$this->assertSame(9, $result['clefId']);
		$this->assertSame(21, $result['notationPresetId']);
	}

	public function testUpdateChecksStoredClefBeforeResolvingTransposition(): void {
		$variant = $this->variant(8, 2, 4, 0, 0, null);
		$this->clefService->expects($this->once())->method('findClefEntity')->with(4)
			->willThrowException(new InvalidArgumentException('Clef not found'));
		$this->presetMapper->expects($this->never())->method('findByClefAndTransposition');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Clef not found');
		$this->service->updatePartVariant($variant, transposition: ['diatonic' => 1, 'chromatic' => 0, 'octave' => 0]);
	}

	public function testUpdateFromPresetRejectsExplicitNotationTogether(): void {
		$variant = $this->variant(8, 2, 4, 0, 0, null);
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Use either a notation preset');
		$this->service->updatePartVariant($variant, 12, ['id' => 9]);
	}

	public function testUpdateDescriptionLeavesNotationUntouched(): void {
		$variant = $this->variant(8, 2, 4, -1, 3, 12);
		$this->mapper->expects($this->once())->method('update')->willReturnArgument(0);
		$this->presetMapper->expects($this->never())->method('findByClefAndTransposition');

		$result = $this->service->updatePartVariant($variant, description: ' Revised ');

		$this->assertSame(12, $result['notationPresetId']);
		$this->assertSame('Revised', $result['description']);
	}

	public function testUpdateWithoutChangesLeavesNotationUntouched(): void {
		$variant = $this->variant(8, 2, 4, -1, 3, 12);
		$this->mapper->expects($this->once())->method('update')->with($variant)->willReturnArgument(0);
		$this->presetMapper->expects($this->never())->method('findByClefAndTransposition');
		$this->clefService->expects($this->never())->method('resolveClef');

		$result = $this->service->updatePartVariant($variant);

		$this->assertSame($variant->jsonSerialize(), $result);
	}

	public function testResolveNotationRejectsNoChangesForStoredVariant(): void {
		$resolveNotation = new ReflectionMethod($this->service, 'resolveNotation');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('No notation changes were provided');
		$resolveNotation->invoke($this->service, null, null, null, $this->variant(8, 2, 4, -1, 3, 12));
	}

	public function testFindAndGetForPart(): void {
		$variant = $this->variant(8, 2, 4, 0, 0, null);
		$variant->setId(6);
		$this->mapper->expects($this->exactly(2))->method('find')->with(6)->willReturn($variant);
		$this->assertSame($variant, $this->service->findPartVariantEntity(6));
		$this->assertSame($variant->jsonSerialize(), $this->service->getPartVariantById(6));

		$this->mapper->expects($this->once())->method('findByPartId')->with(5)->willReturn([$variant]);
		$this->assertSame([$variant->jsonSerialize()], $this->service->getPartVariantsForPart(5));
	}

	public function testGetPartVariantsForScoreSerializesMapperResults(): void {
		$variants = [
			$this->variant(6, 5, 4, 1, 0, 12),
			$this->variant(7, 8, 3, -1, 2, null),
		];
		$this->mapper->expects($this->once())->method('findByScoreId')->with(15)->willReturn($variants);

		$this->assertSame(
			array_map(static fn (PartVariant $variant): array => $variant->jsonSerialize(), $variants),
			$this->service->getPartVariantsForScore(15),
		);
	}

	public function testGetPartVariantsForScoreReturnsEmptyList(): void {
		$this->mapper->expects($this->once())->method('findByScoreId')->with(15)->willReturn([]);

		$this->assertSame([], $this->service->getPartVariantsForScore(15));
	}

	public function testFindTranslatesMissingVariant(): void {
		$this->mapper->method('find')->willThrowException(new DoesNotExistException('missing'));
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Part variant not found');
		$this->service->findPartVariantEntity(99);
	}

	public function testDeleteRemovesVariant(): void {
		$variant = $this->variant(8, 2, 4, 0, 0, null);
		$this->mapper->expects($this->once())->method('find')->with(6)->willReturn($variant);
		$this->mapper->expects($this->once())->method('delete')->with($variant);
		$this->service->deletePartVariant(6);
	}

	private function preset(int $id, int $clefId, int $diatonic, int $chromatic, int $octave): NotationPreset {
		$preset = NotationPreset::fromParams([
			'clefId' => $clefId,
			'transpositionDiatonic' => $diatonic,
			'transpositionChromatic' => $chromatic,
			'transpositionOctave' => $octave,
			'title' => 'Preset',
			'description' => null,
		]);
		$preset->setId($id);
		return $preset;
	}

	/**
	 * @param list<int>|null $ids Preset IDs to return
	 * @return list<NotationPreset>
	 */
	private function matchingPresets(int $count, int $clefId, ?array $ids = null): array {
		$ids ??= range(21, 20 + $count);
		$presets = [];
		foreach (array_slice($ids, 0, $count) as $id) {
			$presets[] = $this->preset($id, $clefId, 0, 0, 0);
		}
		return $presets;
	}

	private function variant(int $id, int $partId, int $clefId, int $diatonic, int $chromatic, ?int $presetId): PartVariant {
		$variant = PartVariant::fromParams([
			'partId' => $partId,
			'clefId' => $clefId,
			'transpositionDiatonic' => $diatonic,
			'transpositionChromatic' => $chromatic,
			'transpositionOctave' => 0,
			'notationPresetId' => $presetId,
			'description' => null,
		]);
		$variant->setId($id);
		return $variant;
	}
}
