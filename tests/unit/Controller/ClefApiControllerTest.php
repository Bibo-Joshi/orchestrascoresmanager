<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Controller\ClefApiController;
use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Service\Exceptions\PermissionDeniedException;
use OCA\OrchestraScoresManager\Service\ClefService;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

final class ClefApiControllerTest extends TestCase {
	private ClefService $service;
	private ClefApiController $controller;

	protected function setUp(): void {
		$this->service = $this->createMock(ClefService::class);
		$this->controller = new ClefApiController(
			'orchestrascoresmanager',
			$this->createMock(IRequest::class),
			$this->service,
		);
	}

	public function testGetClefsReturnsAllClefs(): void {
		$clefs = [['id' => 1, 'sign' => 'G', 'line' => 2, 'octave' => 0, 'title' => null]];
		$this->service->expects($this->once())->method('getAllClefs')->willReturn($clefs);

		$response = $this->controller->getClefs();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($clefs, $response->getData());
	}

	public function testPostClefReturnsCreatedClef(): void {
		$clef = Clef::fromParams(['sign' => 'F', 'line' => 4, 'octave' => 0, 'title' => null]);
		$this->service->expects($this->once())->method('createClef')
			->with('F', 4, 0, null)
			->willReturn($clef);

		$response = $this->controller->postClef('F', 4);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($clef, $response->getData());
	}

	public function testGetClefReturnsOneClef(): void {
		$clef = ['id' => 2, 'sign' => 'C', 'line' => 3, 'octave' => -1, 'title' => 'Alto'];
		$this->service->expects($this->once())->method('getClefById')->with(2)->willReturn($clef);

		$response = $this->controller->getClef(2);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($clef, $response->getData());
	}

	public function testPatchClefLoadsAndUpdatesClef(): void {
		$entity = new Clef();
		$updated = ['id' => 3, 'sign' => 'G', 'line' => 1, 'octave' => 1, 'title' => 'Treble'];
		$this->service->expects($this->once())->method('findClefEntity')->with(3)->willReturn($entity);
		$this->service->expects($this->once())->method('updateClef')
			->with($entity, 'G', 1, 1, 'Treble')
			->willReturn($updated);

		$response = $this->controller->patchClef(3, 'G', 1, 1, 'Treble');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($updated, $response->getData());
	}

	public function testDeleteClefReturnsEmptyResponse(): void {
		$this->service->expects($this->once())->method('deleteClef')->with(4);

		$this->assertSame([], $this->controller->deleteClef(4)->getData());
	}

	public function testMapsInvalidServiceInputToBadRequest(): void {
		$this->service->method('createClef')->willThrowException(new InvalidArgumentException('Invalid clef'));

		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('Invalid clef');
		$this->controller->postClef('X');
	}

	public function testMapsDeniedServiceCallToForbidden(): void {
		$this->service->method('getAllClefs')->willThrowException(new PermissionDeniedException('Denied'));

		$this->expectException(OCSForbiddenException::class);
		$this->expectExceptionMessage('Denied');
		$this->controller->getClefs();
	}
}
