<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use OCA\OrchestraScoresManager\Controller\PartVariantApiController;
use OCA\OrchestraScoresManager\Db\PartVariant;
use OCA\OrchestraScoresManager\Service\PartVariantService;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\IRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PartVariantApiControllerTest extends TestCase {
	private PartVariantService $service;
	private PartVariantApiController $controller;

	protected function setUp(): void {
		$this->service = $this->createMock(PartVariantService::class);
		$this->controller = new PartVariantApiController('orchestrascoresmanager', $this->createMock(IRequest::class), $this->service);
	}

	public function testPatchVariantAcceptsPresetInputAndReturnsAllFields(): void {
		$entity = new PartVariant();
		$updated = ['id' => 1, 'partId' => 2, 'clefId' => 3, 'transposition' => ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0], 'notationPresetId' => 4, 'description' => 'full'];
		$this->service->expects($this->once())->method('findPartVariantEntity')->with(1)->willReturn($entity);
		$this->service->expects($this->once())->method('updatePartVariant')->with($entity, 4, null, null, null)->willReturn($updated);

		$response = $this->controller->patchPartVariant(1, 4);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($updated, $response->getData());
	}

	public function testGetVariantReturnsSerializedVariant(): void {
		$variant = ['id' => 1, 'partId' => 2];
		$this->service->expects($this->once())->method('getPartVariantById')->with(1)->willReturn($variant);

		$response = $this->controller->getPartVariant(1);

		$this->assertSame($variant, $response->getData());
	}

	public function testPatchVariantAcceptsExplicitNotationInput(): void {
		$entity = new PartVariant();
		$clef = ['id' => 3];
		$transposition = ['diatonic' => -2, 'chromatic' => -3, 'octave' => 1];
		$this->service->expects($this->once())->method('findPartVariantEntity')->willReturn($entity);
		$this->service->expects($this->once())->method('updatePartVariant')->with($entity, null, $clef, $transposition, null)->willReturn([]);

		$this->controller->patchPartVariant(1, null, $clef, $transposition);
	}

	public function testPatchMapsMalformedTranspositionTypeToBadRequest(): void {
		$this->service->expects($this->never())->method('findPartVariantEntity');

		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('Transposition values must be integers');
		$this->controller->patchPartVariant(1, null, ['id' => 3], ['diatonic' => 0, 'chromatic' => '0', 'octave' => 0]);
	}

	#[TestWith(['4', null, null, 'The notation preset ID must be an integer'])]
	#[TestWith([null, 'G', null, 'The clef must be an object'])]
	#[TestWith([null, null, '0', 'The transposition must be an object'])]
	#[TestWith([null, ['id' => '3'], null, 'The clef ID must be an integer'])]
	#[TestWith([null, ['octave' => '1'], null, 'The clef octave must be an integer'])]
	#[TestWith([null, ['line' => '2'], null, 'The clef line must be an integer or null'])]
	#[TestWith([null, ['sign' => null], null, 'The clef sign must be a string'])]
	#[TestWith([null, ['title' => 2], null, 'The clef title must be a string or null'])]
	#[TestWith([null, null, ['diatonic' => '0'], 'Transposition values must be integers'])]
	#[TestWith([null, null, ['octave' => '0'], 'Transposition values must be integers'])]
	public function testPatchRejectsMalformedNotation(mixed $presetId, mixed $clef, mixed $transposition, string $message): void {
		$this->service->expects($this->never())->method('findPartVariantEntity');
		$this->service->expects($this->never())->method('updatePartVariant');
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage($message);

		$this->controller->patchPartVariant(1, $presetId, $clef, $transposition);
	}

	public function testDeleteVariantReturnsEmptyResponse(): void {
		$this->service->expects($this->once())->method('deletePartVariant')->with(1);

		$response = $this->controller->deletePartVariant(1);

		$this->assertSame([], $response->getData());
	}
}
