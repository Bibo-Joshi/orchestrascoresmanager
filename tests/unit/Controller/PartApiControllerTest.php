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

	public function testGetPartVariantsReturnsVariants(): void {
		$variants = [['id' => 1, 'partId' => 2]];
		$this->variantService->expects($this->once())->method('getPartVariantsForPart')->with(2)->willReturn($variants);

		$response = $this->controller->getPartVariants(2);

		$this->assertSame($variants, $response->getData());
	}

}
