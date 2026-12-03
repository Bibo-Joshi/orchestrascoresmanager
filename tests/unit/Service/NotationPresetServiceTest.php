<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Policy\NotationPresetPolicy;
use OCA\OrchestraScoresManager\Service\AuthorizationService;
use OCA\OrchestraScoresManager\Service\ClefService;
use OCA\OrchestraScoresManager\Service\NotationPresetService;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for NotationPresetService.
 */
final class NotationPresetServiceTest extends TestCase {
	private NotationPresetMapper $presetMapper;
	private ClefService $clefService;
	private NotationPresetService $service;

	protected function setUp(): void {
		parent::setUp();
		$this->presetMapper = $this->createMock(NotationPresetMapper::class);
		$this->clefService = $this->createMock(ClefService::class);
		$authorizationService = $this->createMock(AuthorizationService::class);
		$policy = $this->createMock(NotationPresetPolicy::class);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text, array $parameters = []): string => vsprintf($text, $parameters));
		$this->service = new NotationPresetService($this->presetMapper, $this->clefService, $authorizationService, $policy, $l10n);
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

	public function testCreateRejectsOutOfRangeTransposition(): void {
		$this->clefService->method('resolveClef')->willReturn(new Clef());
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
		$this->clefService->method('resolveClef')->willReturn(new Clef());
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('must contain diatonic');
		$this->service->createNotationPreset(['id' => 1], ['diatonic' => 0], 'Preset');
	}

	public function testCreateRejectsEmptyTitle(): void {
		$this->clefService->method('resolveClef')->willReturn(new Clef());
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('title is required');
		$this->service->createNotationPreset(
			['id' => 1],
			['diatonic' => 0, 'chromatic' => 0, 'octave' => 0],
			'  ',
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
}
