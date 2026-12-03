<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use OCA\OrchestraScoresManager\Controller\NotationPresetApiController;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Service\NotationPresetService;
use OCA\OrchestraScoresManager\Service\Exceptions\PermissionDeniedException;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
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

	public function testGetNotationPresetsReturnsAllPresets(): void {
		$presets = [['id' => 1, 'clefId' => 2]];
		$this->service->expects($this->once())->method('getAllNotationPresets')->willReturn($presets);

		$response = $this->controller->getNotationPresets();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($presets, $response->getData());
	}

	public function testGetNotationPresetReturnsOnePreset(): void {
		$preset = ['id' => 1, 'clefId' => 2];
		$this->service->expects($this->once())->method('getNotationPresetById')->with(1)->willReturn($preset);

		$this->assertSame($preset, $this->controller->getNotationPreset(1)->getData());
	}

	public function testDeleteNotationPresetReturnsEmptyResponse(): void {
		$this->service->expects($this->once())->method('deleteNotationPreset')->with(1);

		$this->assertSame([], $this->controller->deleteNotationPreset(1)->getData());
	}

	public function testPostMapsInvalidServiceInputToBadRequest(): void {
		$this->service->method('createNotationPreset')->willThrowException(new \InvalidArgumentException('Invalid preset'));

		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('Invalid preset');
		$this->controller->postNotationPreset(['id' => '8'], ['diatonic' => 0], 'Preset');
	}

	public function testPatchPassesReplacementFieldsToService(): void {
		$preset = new NotationPreset();
		$clef = ['sign' => 'G', 'line' => 2];
		$transposition = ['diatonic' => 1, 'chromatic' => 2, 'octave' => 0];
		$updated = ['id' => 3, 'clefId' => 12, 'title' => 'Updated'];
		$this->service->method('findNotationPresetEntity')->willReturn($preset);
		$this->service->expects($this->once())->method('updateNotationPreset')
			->with($preset, $clef, $transposition, 'Updated', 'Description')
			->willReturn($updated);

		$this->assertSame(
			$updated,
			$this->controller->patchNotationPreset(3, $clef, $transposition, 'Updated', 'Description')->getData(),
		);
	}

	public function testMapsDeniedServiceCallToForbidden(): void {
		$this->service->method('getAllNotationPresets')->willThrowException(new PermissionDeniedException('Denied'));

		$this->expectException(OCSForbiddenException::class);
		$this->expectExceptionMessage('Denied');
		$this->controller->getNotationPresets();
	}
}
