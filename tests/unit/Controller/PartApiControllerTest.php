<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use OCA\OrchestraScoresManager\Controller\PartApiController;
use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Service\PartService;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

final class PartApiControllerTest extends TestCase {
	private PartService $service;
	private PartApiController $controller;

	protected function setUp(): void {
		$this->service = $this->createMock(PartService::class);
		$this->controller = new PartApiController('orchestrascoresmanager', $this->createMock(IRequest::class), $this->service);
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
}
