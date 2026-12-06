<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use OCA\OrchestraScoresManager\Controller\PartApiController;
use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Service\PartService;
use OCA\OrchestraScoresManager\Service\PartVariantService;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\IRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PartApiControllerTest extends TestCase {
	private PartService $service;
	private PartVariantService $variantService;
	private PartApiController $controller;

	protected function setUp(): void {
		$this->service = $this->createMock(PartService::class);
		$this->variantService = $this->createMock(PartVariantService::class);
		$this->controller = new PartApiController('orchestrascoresmanager', $this->createMock(IRequest::class), $this->service, $this->variantService);
	}

	public function testGetPartReturnsPart(): void {
		$part = ['id' => 3, 'scoreId' => 4, 'title' => 'Oboe', 'description' => null];
		$this->service->expects($this->once())->method('getPartById')->with(3)->willReturn($part);

		$response = $this->controller->getPart(3);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($part, $response->getData());
	}

	public function testDeletePartReturnsEmptyResponse(): void {
		$this->service->expects($this->once())->method('deletePart')->with(3);

		$response = $this->controller->deletePart(3);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame([], $response->getData());
	}

	public function testPatchPartLoadsEntityAndReturnsCompleteObject(): void {
		$entity = new Part();
		$updated = ['id' => 3, 'scoreId' => 4, 'title' => 'Oboe', 'description' => 'double reed'];
		$this->service->expects($this->once())->method('findPartEntity')->with(3)->willReturn($entity);
		$this->service->expects($this->once())->method('updatePart')->with($entity, 'Oboe', null)->willReturn($updated);

		$response = $this->controller->patchPart(3, 'Oboe');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($updated, $response->getData());
	}

	public function testPostPartVariantAcceptsExplicitNotation(): void {
		$clef = ['sign' => 'G', 'line' => 2];
		$transposition = ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0];
		$this->variantService->expects($this->once())->method('createPartVariant')
			->with(2, null, $clef, $transposition, null)->willReturn([]);

		$this->controller->postPartVariant(2, null, $clef, $transposition);
	}

	public function testPostMapsMalformedClefTypesToBadRequest(): void {
		$this->variantService->expects($this->never())->method('createPartVariant');

		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('The clef value must be an integer');
		$this->controller->postPartVariant(2, null, ['id' => '3'], ['diatonic' => 0, 'chromatic' => 0, 'octave' => 0]);
	}

	public function testPostMapsMalformedPresetIdToBadRequest(): void {
		$this->variantService->expects($this->never())->method('createPartVariant');

		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('notation preset ID must be an integer');
		$this->controller->postPartVariant(2, '4');
	}

	#[TestWith([null, 'G', null, 'The clef must be an object'])]
	#[TestWith([null, null, '0', 'The transposition must be an object'])]
	#[TestWith([null, ['octave' => '1'], null, 'The clef value must be an integer'])]
	#[TestWith([null, ['line' => '2'], null, 'The clef line must be an integer or null'])]
	#[TestWith([null, ['sign' => 2], null, 'The clef value must be a string or null'])]
	#[TestWith([null, ['title' => 2], null, 'The clef value must be a string or null'])]
	#[TestWith([null, null, ['diatonic' => '0'], 'Transposition values must be integers'])]
	#[TestWith([null, null, ['chromatic' => '0'], 'Transposition values must be integers'])]
	#[TestWith([null, null, ['octave' => '0'], 'Transposition values must be integers'])]
	public function testPostRejectsMalformedNotation(mixed $presetId, mixed $clef, mixed $transposition, string $message): void {
		$this->variantService->expects($this->never())->method('createPartVariant');
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage($message);

		$this->controller->postPartVariant(2, $presetId, $clef, $transposition);
	}

	public function testGetPartVariantsReturnsVariants(): void {
		$variants = [['id' => 1, 'partId' => 2]];
		$this->variantService->expects($this->once())->method('getPartVariantsForPart')->with(2)->willReturn($variants);

		$response = $this->controller->getPartVariants(2);

		$this->assertSame($variants, $response->getData());
	}

}
