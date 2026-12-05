<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use OCA\OrchestraScoresManager\Controller\PartApiController;
use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Db\PartVariant;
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

	public function testPostPartReturnsCreatedObject(): void {
		$part = ['id' => 3, 'scoreId' => 4, 'title' => 'Flute', 'description' => null];
		$this->service->expects($this->once())->method('createPart')->with(4, 'Flute', null)->willReturn($part);

		$response = $this->controller->postPart(4, 'Flute');

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($part, $response->getData());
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

	public function testPostPartVariantReturnsCreatedObject(): void {
		$variant = ['id' => 6, 'partId' => 3];
		$this->variantService->expects($this->once())->method('createPartVariant')
			->with(3, 8, null, null, null)->willReturn($variant);

		$response = $this->controller->postPartVariant(3, 8);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($variant, $response->getData());
	}

	public function testPatchPartVariantRejectsInvalidTranspositionTypes(): void {
		$this->variantService->expects($this->never())->method('findPartVariantEntity');

		$this->expectException(OCSBadRequestException::class);
		$this->controller->patchPartVariant(3, null, null, ['diatonic' => '0']);
	}

	public function testGetPartVariantsReturnsVariants(): void {
		$variants = [['id' => 6, 'partId' => 3]];
		$this->variantService->expects($this->once())->method('getPartVariantsForPart')->with(3)->willReturn($variants);

		$response = $this->controller->getPartVariants(3);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($variants, $response->getData());
	}

	public function testGetPartVariantReturnsVariant(): void {
		$variant = ['id' => 6, 'partId' => 3];
		$this->variantService->expects($this->once())->method('getPartVariantById')->with(6)->willReturn($variant);

		$response = $this->controller->getPartVariant(6);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($variant, $response->getData());
	}

	public function testPatchPartVariantLoadsAndUpdatesVariant(): void {
		$entity = new PartVariant();
		$updated = ['id' => 6, 'partId' => 3];
		$this->variantService->expects($this->once())->method('findPartVariantEntity')->with(6)->willReturn($entity);
		$this->variantService->expects($this->once())->method('updatePartVariant')
			->with($entity, 8, null, null, null)->willReturn($updated);

		$response = $this->controller->patchPartVariant(6, 8);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($updated, $response->getData());
	}

	public function testDeletePartVariantReturnsEmptyResponse(): void {
		$this->variantService->expects($this->once())->method('deletePartVariant')->with(6);

		$response = $this->controller->deletePartVariant(6);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame([], $response->getData());
	}

	public function testPostPartVariantRejectsInvalidPresetId(): void {
		$this->variantService->expects($this->never())->method('createPartVariant');

		$this->expectException(OCSBadRequestException::class);
		$this->controller->postPartVariant(3, '8');
	}

	public function testPostPartVariantRejectsInvalidClefTypes(): void {
		$this->variantService->expects($this->never())->method('createPartVariant');

		$this->expectException(OCSBadRequestException::class);
		$this->controller->postPartVariant(3, null, ['id' => '8']);
	}
}
