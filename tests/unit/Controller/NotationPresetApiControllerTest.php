<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use OCA\OrchestraScoresManager\Controller\NotationPresetApiController;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Service\NotationPresetService;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\IRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for notation preset request validation and dispatch.
 */
final class NotationPresetApiControllerTest extends TestCase {
	private NotationPresetService $service;
	private NotationPresetApiController $controller;

	protected function setUp(): void {
		parent::setUp();
		$this->service = $this->createMock(NotationPresetService::class);
		$this->controller = new NotationPresetApiController(
			'orchestrascoresmanager',
			$this->createMock(IRequest::class),
			$this->service,
		);
	}

	public function testPostWithExistingClefId(): void {
		$result = ['id' => 1, 'clefId' => 8, 'transposition' => ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'title' => 'Flute', 'description' => null];
		$this->service->expects($this->once())
			->method('createNotationPreset')
			->with(['id' => 8], ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'Flute', null)
			->willReturn($result);

		$response = $this->controller->postNotationPreset(
			['id' => 8],
			['diatonic' => 0, 'chromatic' => 0, 'octave' => 0],
			'Flute',
		);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($result, $response->getData());
	}

	public function testPostWithNewClefNotation(): void {
		$clef = ['sign' => 'G', 'line' => 2, 'title' => 'Violin'];
		$result = ['id' => 2, 'clefId' => 9, 'transposition' => ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'title' => 'Violin', 'description' => null];
		$this->service->expects($this->once())
			->method('createNotationPreset')
			->with($clef, ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'Violin', null)
			->willReturn($result);

		$response = $this->controller->postNotationPreset(
			$clef,
			['diatonic' => 0, 'chromatic' => 0, 'octave' => 0],
			'Violin',
		);

		$this->assertSame($result, $response->getData());
	}

	public function testPatchWithExistingClefId(): void {
		$preset = new NotationPreset();
		$result = ['id' => 3, 'clefId' => 7, 'transposition' => ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'title' => 'Flute', 'description' => null];
		$this->service->expects($this->once())->method('findNotationPresetEntity')->with(3)->willReturn($preset);
		$this->service->expects($this->once())
			->method('updateNotationPreset')
			->with($preset, ['id' => 7], null, null, null)
			->willReturn($result);

		$response = $this->controller->patchNotationPreset(3, ['id' => 7]);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($result, $response->getData());
	}

	public function testPatchWithNewClefNotation(): void {
		$preset = new NotationPreset();
		$clef = ['sign' => 'F', 'line' => 4, 'octave' => -1];
		$result = ['id' => 3, 'clefId' => 12, 'transposition' => ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'title' => 'Bassoon', 'description' => null];
		$this->service->method('findNotationPresetEntity')->willReturn($preset);
		$this->service->expects($this->once())
			->method('updateNotationPreset')
			->with($preset, $clef, null, null, null)
			->willReturn($result);

		$this->assertSame($result, $this->controller->patchNotationPreset(3, $clef)->getData());
	}

	#[TestWith([['id' => '8']])]
	#[TestWith([['sign' => ['G']]])]
	#[TestWith([['sign' => 'G', 'line' => '2']])]
	#[TestWith([['sign' => 'G', 'octave' => '1']])]
	#[TestWith([['sign' => 'G', 'title' => 12]])]
	public function testPostRejectsWrongClefFieldTypes(array $clef): void {
		$this->service->expects($this->never())->method('createNotationPreset');

		$this->expectException(OCSBadRequestException::class);
		$this->controller->postNotationPreset($clef, ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'Preset');
	}

	public function testPostRejectsNonIntegerTransposition(): void {
		$this->service->expects($this->never())->method('createNotationPreset');

		$this->expectException(OCSBadRequestException::class);
		$this->controller->postNotationPreset(['id' => 3], ['diatonic' => '0'], 'Preset');
	}

	public function testPatchRejectsWrongClefFieldType(): void {
		$this->service->expects($this->never())->method('findNotationPresetEntity');

		$this->expectException(OCSBadRequestException::class);
		$this->controller->patchNotationPreset(3, ['id' => '7']);
	}
}
