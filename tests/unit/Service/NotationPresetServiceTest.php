<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Policy\NotationPresetPolicy;
use OCA\OrchestraScoresManager\Service\AuthorizationService;
use OCA\OrchestraScoresManager\Service\ClefService;
use OCA\OrchestraScoresManager\Service\NotationPresetService;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\IDBConnection;
use OCP\IL10N;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for NotationPresetService.
 */
final class NotationPresetServiceTest extends TestCase {
	private NotationPresetMapper $presetMapper;
	private PartVariantMapper $partVariantMapper;
	private ClefService $clefService;
	private IDBConnection $db;
	private NotationPresetService $service;

	protected function setUp(): void {
		parent::setUp();
		$this->presetMapper = $this->createMock(NotationPresetMapper::class);
		$this->partVariantMapper = $this->createMock(PartVariantMapper::class);
		$this->clefService = $this->createMock(ClefService::class);
		$this->db = $this->createMock(IDBConnection::class);
		$authorizationService = $this->createMock(AuthorizationService::class);
		$policy = $this->createMock(NotationPresetPolicy::class);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text, array $parameters = []): string => vsprintf($text, $parameters));
		$this->service = new NotationPresetService($this->presetMapper, $this->partVariantMapper, $this->clefService, $authorizationService, $policy, $this->db, $l10n);
	}

	public function testCreateRollsBackWhenPresetInsertFails(): void {
		$clef = new Clef();
		$clef->setId(6);
		$this->clefService->method('resolveClef')->willReturn($clef);
		$this->presetMapper->method('insert')->willThrowException(new \RuntimeException('Insert failed'));
		$this->db->expects($this->once())->method('beginTransaction');
		$this->db->expects($this->once())->method('rollBack');
		$this->db->expects($this->never())->method('commit');
		$this->expectException(\RuntimeException::class);
		$this->service->createNotationPreset(['sign' => 'G', 'line' => 2], ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'Preset');
	}

	public function testUpdateRollsBackWhenUnlinkingVariantsFails(): void {
		$preset = NotationPreset::fromParams([
			'clefId' => 1,
			'transpositionDiatonic' => 0,
			'transpositionChromatic' => 0,
			'transpositionOctave' => 0,
			'title' => 'Preset',
			'description' => null,
		]);
		$clef = new Clef();
		$clef->setId(2);
		$this->clefService->method('resolveClef')->willReturn($clef);
		$this->presetMapper->method('update')->willReturnArgument(0);
		$this->partVariantMapper->method('unlinkMismatchingForPreset')->willThrowException(new \RuntimeException('Unlink failed'));
		$this->db->expects($this->once())->method('rollBack');
		$this->db->expects($this->never())->method('commit');
		$this->expectException(\RuntimeException::class);
		$this->service->updateNotationPreset($preset, ['sign' => 'F', 'line' => 4]);
	}

	public function testCreateResolvesClefAndNormalizesFields(): void {
		$clef = new Clef();
		$clef->setId(6);
		$this->clefService->expects($this->once())->method('resolveClef')->with(['id' => 6])->willReturn($clef);
		$this->presetMapper->expects($this->once())
			->method('insert')
			->with($this->callback(static fn (NotationPreset $preset): bool => $preset->getClefId() === 6
				&& $preset->getTranspositionDiatonic() === -2
				&& $preset->getTranspositionChromatic() === -3
				&& $preset->getTranspositionOctave() === 1
				&& $preset->getTitle() === 'Clarinet in A'
				&& $preset->getDescription() === null))
			->willReturnCallback(static function (NotationPreset $preset): NotationPreset {
				$preset->setId(12);
				return $preset;
			});

		$result = $this->service->createNotationPreset(
			['id' => 6],
			['diatonic' => -2, 'chromatic' => -3, 'octave' => 1],
			' Clarinet in A ',
			'  ',
		);

		$this->assertSame(12, $result['id']);
		$this->assertSame('Clarinet in A', $result['title']);
		$this->assertNull($result['description']);
	}

	public function testFindAndGetNotationPresetSerializeEntity(): void {
		$preset = NotationPreset::fromParams([
			'clefId' => 1,
			'transpositionDiatonic' => 0,
			'transpositionChromatic' => 0,
			'transpositionOctave' => 0,
			'title' => 'Flute',
			'description' => null,
		]);
		$preset->setId(2);
		$this->presetMapper->expects($this->exactly(2))->method('find')->with(2)->willReturn($preset);

		$this->assertSame($preset, $this->service->findNotationPresetEntity(2));
		$this->assertSame($preset->jsonSerialize(), $this->service->getNotationPresetById(2));
	}

	#[DataProvider('missingPresetExceptionProvider')]
	public function testFindNotationPresetTranslatesMissingRows(\Throwable $exception): void {
		$this->presetMapper->method('find')->willThrowException($exception);

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Notation preset not found');
		$this->service->findNotationPresetEntity(999);
	}

	/**
	 * @return array<string, array{\Throwable}>
	 */
	public static function missingPresetExceptionProvider(): array {
		return [
			'not found' => [new DoesNotExistException('missing')],
			'multiple rows' => [new MultipleObjectsReturnedException('multiple')],
		];
	}

	public function testGetAllNotationPresetsSerializesRows(): void {
		$preset = NotationPreset::fromParams([
			'clefId' => 1,
			'transpositionDiatonic' => 0,
			'transpositionChromatic' => 0,
			'transpositionOctave' => 0,
			'title' => 'Flute',
			'description' => null,
		]);
		$preset->setId(2);
		$this->presetMapper->expects($this->once())->method('findAll')->willReturn([$preset]);

		$this->assertSame([$preset->jsonSerialize()], $this->service->getAllNotationPresets());
	}

	public function testCreateRejectsOutOfRangeTransposition(): void {
		$this->clefService->expects($this->never())->method('resolveClef');
		$this->presetMapper->expects($this->never())->method('insert');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('between -48 and 48');
		$this->service->createNotationPreset(
			['id' => 1],
			['diatonic' => 0, 'chromatic' => 49, 'octave' => 0],
			'Preset',
		);
	}

	public function testCreateRejectsMissingTranspositionValue(): void {
		$this->clefService->expects($this->never())->method('resolveClef');
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('must contain diatonic');
		$this->service->createNotationPreset(['id' => 1], ['diatonic' => 0], 'Preset');
	}

	#[DataProvider('invalidTranspositionProvider')]
	public function testCreateRejectsInvalidTransposition(array $transposition, string $message): void {
		$this->clefService->expects($this->never())->method('resolveClef');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage($message);
		$this->service->createNotationPreset(['id' => 1], $transposition, 'Preset');
	}

	/**
	 * @return array<string, array{array, string}>
	 */
	public static function invalidTranspositionProvider(): array {
		return [
			'unknown key' => [['diatonic' => 0, 'chromatic' => 0, 'octave' => 0, 'extra' => 1], 'must contain diatonic'],
			'not an integer' => [['diatonic' => '0', 'chromatic' => 0, 'octave' => 0], 'values must be integers'],
			'chromatic is not an integer' => [['diatonic' => 0, 'chromatic' => '0', 'octave' => 0], 'values must be integers'],
			'octave is not an integer' => [['diatonic' => 0, 'chromatic' => 0, 'octave' => '0'], 'values must be integers'],
			'diatonic too low' => [['diatonic' => -36, 'chromatic' => 0, 'octave' => 0], 'between -35 and 35'],
			'diatonic too high' => [['diatonic' => 36, 'chromatic' => 0, 'octave' => 0], 'between -35 and 35'],
			'chromatic too low' => [['diatonic' => 0, 'chromatic' => -49, 'octave' => 0], 'between -48 and 48'],
			'chromatic too high' => [['diatonic' => 0, 'chromatic' => 49, 'octave' => 0], 'between -48 and 48'],
			'octave too low' => [['diatonic' => 0, 'chromatic' => 0, 'octave' => -5], 'between -4 and 4'],
			'octave too high' => [['diatonic' => 0, 'chromatic' => 0, 'octave' => 5], 'between -4 and 4'],
		];
	}

	public function testCreateRejectsEmptyTitle(): void {
		$this->clefService->expects($this->never())->method('resolveClef');
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('title is required');
		$this->service->createNotationPreset(
			['id' => 1],
			['diatonic' => 0, 'chromatic' => 0, 'octave' => 0],
			'  ',
		);
	}

	public function testCreateRejectsOverlongTitle(): void {
		$this->clefService->expects($this->never())->method('resolveClef');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('title must not be longer than 160 characters');
		$this->service->createNotationPreset(
			['id' => 1],
			['diatonic' => 0, 'chromatic' => 0, 'octave' => 0],
			str_repeat('x', 161),
		);
	}

	public function testUpdateReturnsCompleteSerializedPreset(): void {
		$preset = NotationPreset::fromParams([
			'clefId' => 1,
			'transpositionDiatonic' => 0,
			'transpositionChromatic' => 0,
			'transpositionOctave' => 0,
			'title' => 'Original',
			'description' => 'Existing',
		]);
		$preset->setId(8);
		$this->presetMapper->expects($this->once())->method('update')->willReturnArgument(0);

		$result = $this->service->updateNotationPreset($preset, title: ' Updated ');

		$this->assertSame([
			'id' => 8,
			'clefId' => 1,
			'transposition' => ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0],
			'title' => 'Updated',
			'description' => 'Existing',
		], $result);
	}

	public function testUpdateAppliesClefTranspositionAndDescriptionChanges(): void {
		$preset = NotationPreset::fromParams([
			'clefId' => 1,
			'transpositionDiatonic' => 0,
			'transpositionChromatic' => 0,
			'transpositionOctave' => 0,
			'title' => 'Original',
			'description' => 'Original description',
		]);
		$preset->setId(8);
		$clef = new Clef();
		$clef->setId(5);
		$this->clefService->expects($this->once())->method('resolveClef')->with(['id' => 5])->willReturn($clef);
		$this->presetMapper->expects($this->once())->method('update')->willReturnArgument(0);
		$this->partVariantMapper->expects($this->once())->method('unlinkMismatchingForPreset')->with($preset);

		$result = $this->service->updateNotationPreset(
			$preset,
			['id' => 5],
			['diatonic' => -2, 'chromatic' => 3, 'octave' => 1],
			' New title ',
			'  ',
		);

		$this->assertSame(5, $result['clefId']);
		$this->assertSame(['diatonic' => -2, 'chromatic' => 3, 'octave' => 1], $result['transposition']);
		$this->assertSame('New title', $result['title']);
		$this->assertNull($result['description']);
	}

	public function testUpdateRejectsInvalidTranspositionBeforeWriting(): void {
		$preset = new NotationPreset();
		$this->presetMapper->expects($this->never())->method('update');

		$this->expectException(InvalidArgumentException::class);
		$this->service->updateNotationPreset($preset, transposition: ['diatonic' => 0]);
	}

	public function testUpdateRejectsAnEmptyTitleBeforeWriting(): void {
		$preset = new NotationPreset();
		$this->presetMapper->expects($this->never())->method('update');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('title is required');
		$this->service->updateNotationPreset($preset, title: '  ');
	}

	public function testDeleteRemovesExistingPreset(): void {
		$preset = new NotationPreset();
		$preset->setId(7);
		$this->presetMapper->expects($this->once())->method('find')->with(7)->willReturn($preset);
		$this->presetMapper->expects($this->once())->method('delete')->with($preset);
		$this->partVariantMapper->expects($this->once())->method('unlinkNotationPreset')->with(7);

		$this->service->deleteNotationPreset(7);
	}

	public function testDeleteUnknownPresetIsRejected(): void {
		$this->presetMapper->method('find')->willThrowException(new DoesNotExistException('missing'));
		$this->presetMapper->expects($this->never())->method('delete');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Notation preset not found');
		$this->service->deleteNotationPreset(999);
	}
}
