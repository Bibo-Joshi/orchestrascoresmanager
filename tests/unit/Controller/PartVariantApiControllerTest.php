<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use OCA\OrchestraScoresManager\Controller\PartVariantApiController;
use OCA\OrchestraScoresManager\Db\PartVariant;
use OCA\OrchestraScoresManager\Service\PartVariantService;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

final class PartVariantApiControllerTest extends TestCase {
	private PartVariantService $service;
	private PartVariantApiController $controller;

	protected function setUp(): void {
		$this->service = $this->createMock(PartVariantService::class);
		$this->controller = new PartVariantApiController('orchestrascoresmanager', $this->createMock(IRequest::class), $this->service);
	}

	public function testPostVariantAcceptsPresetInput(): void {
		$variant = ['id' => 1, 'partId' => 2, 'clefId' => 3, 'transposition' => ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'notationPresetId' => 4, 'description' => null];
		$this->service->expects($this->once())->method('create')->with(2, 4, null, null, null)->willReturn($variant);

		$response = $this->controller->postPartVariant(2, 4);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($variant, $response->getData());
	}

	public function testPostVariantAcceptsExplicitClefAndTransposition(): void {
		$clef = ['sign' => 'G', 'line' => 2];
		$transposition = ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0];
		$this->service->expects($this->once())->method('create')->with(2, null, $clef, $transposition, null)->willReturn([]);

		$this->controller->postPartVariant(2, null, $clef, $transposition);
	}

	public function testPatchVariantAcceptsPresetInputAndReturnsAllFields(): void {
		$entity = new PartVariant();
		$updated = ['id' => 1, 'partId' => 2, 'clefId' => 3, 'transposition' => ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'notationPresetId' => 4, 'description' => 'full'];
		$this->service->expects($this->once())->method('find')->with(1)->willReturn($entity);
		$this->service->expects($this->once())->method('update')->with($entity, 4, null, null, null)->willReturn($updated);

		$response = $this->controller->patchPartVariant(1, 4);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($updated, $response->getData());
	}

	public function testPatchVariantAcceptsExplicitNotationInput(): void {
		$entity = new PartVariant();
		$clef = ['id' => 3];
		$transposition = ['diatonic' => -2, 'chromatic' => -3, 'octave' => 1];
		$this->service->expects($this->once())->method('find')->willReturn($entity);
		$this->service->expects($this->once())->method('update')->with($entity, null, $clef, $transposition, null)->willReturn([]);

		$this->controller->patchPartVariant(1, null, $clef, $transposition);
	}

	public function testPostMapsMalformedClefTypesToBadRequest(): void {
		$this->service->expects($this->never())->method('create');

		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('The clef ID must be an integer');
		$this->controller->postPartVariant(2, null, ['id' => '3'], ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0]);
	}

	public function testPatchMapsMalformedTranspositionTypeToBadRequest(): void {
		$this->service->expects($this->never())->method('find');

		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('Transposition values must be integers');
		$this->controller->patchPartVariant(1, null, ['id' => 3], ['diatonic' => 0, 'chromatic' => '0', 'octave' => 0]);
	}

	public function testPostMapsMalformedPresetIdToBadRequest(): void {
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('notation preset ID must be an integer');
		$this->controller->postPartVariant(2, '4');
	}
}
