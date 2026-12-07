<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Controller\ConductorsScoreApiController;
use OCA\OrchestraScoresManager\Db\ConductorsScore;
use OCA\OrchestraScoresManager\Service\ConductorsScoreService;
use OCA\OrchestraScoresManager\Service\Exceptions\PermissionDeniedException;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

final class ConductorsScoreApiControllerTest extends TestCase {
	private ConductorsScoreService $service;
	private ConductorsScoreApiController $controller;

	protected function setUp(): void {
		parent::setUp();
		$this->service = $this->createMock(ConductorsScoreService::class);
		$this->controller = new ConductorsScoreApiController('orchestrascoresmanager', $this->createMock(IRequest::class), $this->service);
	}

	public function testGetForScoreReturnsList(): void {
		$data = [['id' => 1, 'scoreId' => 5, 'type' => 'full', 'description' => null]];
		$this->service->expects($this->once())->method('getForScore')->with(5)->willReturn($data);
		$response = $this->controller->getForScore(5);
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($data, $response->getData());
	}

	public function testPostForScoreReturnsCreated(): void {
		$data = ['id' => 1, 'scoreId' => 5, 'type' => 'condensed', 'description' => 'Reduced'];
		$this->service->expects($this->once())->method('create')->with(5, 'condensed', 'Reduced')->willReturn($data);
		$response = $this->controller->postForScore(5, 'condensed', 'Reduced');
		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($data, $response->getData());
	}

	public function testGetReturnsConductorsScore(): void {
		$data = ['id' => 3, 'scoreId' => 5, 'type' => 'full', 'description' => null];
		$this->service->expects($this->once())->method('get')->with(3)->willReturn($data);
		$response = $this->controller->get(3);
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($data, $response->getData());
	}

	public function testPatchFindsAndUpdatesConductorsScore(): void {
		$entity = new ConductorsScore();
		$data = ['id' => 3, 'scoreId' => 5, 'type' => 'full', 'description' => 'Updated'];
		$this->service->expects($this->once())->method('find')->with(3)->willReturn($entity);
		$this->service->expects($this->once())->method('update')->with($entity, 5, 'full', 'Updated')->willReturn($data);
		$response = $this->controller->patch(3, 5, 'full', 'Updated');
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($data, $response->getData());
	}

	public function testDeleteReturnsEmptyResponse(): void {
		$this->service->expects($this->once())->method('delete')->with(3);
		$response = $this->controller->delete(3);
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame([], $response->getData());
	}

	public function testServiceExceptionsMapToBadRequestAndForbidden(): void {
		$this->service->method('getForScore')->willThrowException(new InvalidArgumentException('Score not found'));
		try {
			$this->controller->getForScore(55);
			$this->fail('Invalid input should map to bad request');
		} catch (OCSBadRequestException $e) {
			$this->assertSame('Score not found', $e->getMessage());
		}
		$this->service->method('get')->willThrowException(new PermissionDeniedException('Denied'));
		$this->expectException(OCSForbiddenException::class);
		$this->expectExceptionMessage('Denied');
		$this->controller->get(3);
	}
}
