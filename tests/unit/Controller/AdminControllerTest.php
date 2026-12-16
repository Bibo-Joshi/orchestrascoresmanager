<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use OCA\OrchestraScoresManager\Controller\AdminController;
use OCA\OrchestraScoresManager\Service\ConfigService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\IRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for AdminController.
 */
final class AdminControllerTest extends TestCase {
	private ConfigService $configService;
	private IRequest $request;
	private AdminController $controller;

	protected function setUp(): void {
		parent::setUp();

		$this->configService = $this->createMock(ConfigService::class);
		$this->request = $this->createMock(IRequest::class);

		$this->controller = new AdminController(
			'orchestrascoresmanager',
			$this->request,
			$this->configService
		);
	}

	#[TestWith([['admin', 'editors', 'orchestra']])]
	#[TestWith([[]])]
	public function testGetEditGroupsReturnsSettings(array $groups): void {
		$this->configService->expects($this->once())
			->method('getAllowedEditGroups')
			->willReturn($groups);

		$response = $this->controller->getEditGroups();

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals(['editGroups' => $groups], $response->getData());
		$this->assertEquals(Http::STATUS_OK, $response->getStatus());
	}

	#[TestWith([['admin', 'musicians']])]
	#[TestWith([[]])]
	public function testPostEditGroupsUpdatesSettings(array $groups): void {
		$this->configService->expects($this->once())
			->method('setAllowedEditGroups')
			->with($groups);

		$this->configService->expects($this->once())
			->method('getAllowedEditGroups')
			->willReturn($groups);

		$response = $this->controller->postEditGroups($groups);

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals(['editGroups' => $groups], $response->getData());
		$this->assertEquals(Http::STATUS_OK, $response->getStatus());
	}

	#[TestWith([[]])]
	#[TestWith([['composer' => true, 'medleyContents' => false]])]
	#[TestWith([['bpm' => true, 'key' => true]])]
	#[TestWith([['bpm' => false, 'key' => true]])]
	#[TestWith([['bpm' => true, 'key' => false]])]
	#[TestWith([['bpm' => false, 'key' => false]])]
	#[TestWith([['bpm' => false]])]
	#[TestWith([['key' => false]])]
	#[TestWith([['composer' => false, 'bpm' => true, 'key' => false]])]
	public function testGetAvailableScoreFields(array $fields): void {
		$this->configService->expects($this->once())
			->method('getAvailableScoreFields')
			->willReturn($fields);

		$response = $this->controller->getAvailableScoreFields();

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals(['fields' => (object)$fields], $response->getData());
		$this->assertSame(
			json_encode(['fields' => (object)$fields], JSON_THROW_ON_ERROR),
			json_encode($response->getData(), JSON_THROW_ON_ERROR),
		);
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
	}

	#[TestWith([[]])]
	#[TestWith([['composer' => true, 'medleyContents' => false]])]
	#[TestWith([['publisher' => false, 'difficulty' => false]])]
	#[TestWith([['bpm' => true, 'key' => true]])]
	#[TestWith([['bpm' => false, 'key' => true]])]
	#[TestWith([['bpm' => true, 'key' => false]])]
	#[TestWith([['bpm' => false, 'key' => false]])]
	#[TestWith([['bpm' => false]])]
	#[TestWith([['key' => false]])]
	#[TestWith([['composer' => false, 'bpm' => true, 'key' => false]])]
	public function testPostAvailableScoreFields(array $fields): void {
		$this->configService->expects($this->once())
			->method('setAvailableScoreFields')
			->with($fields);

		$this->configService->expects($this->once())
			->method('getAvailableScoreFields')
			->willReturn($fields);

		$response = $this->controller->postAvailableScoreFields($fields);

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals(['fields' => (object)$fields], $response->getData());
		$this->assertSame(
			json_encode(['fields' => (object)$fields], JSON_THROW_ON_ERROR),
			json_encode($response->getData(), JSON_THROW_ON_ERROR),
		);
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
	}

	#[TestWith([['title' => false]])]
	#[TestWith([['title' => true]])]
	#[TestWith([['duration' => false]])]
	#[TestWith([['duration' => true]])]
	#[TestWith([['tags' => false]])]
	#[TestWith([['tags' => true]])]
	#[TestWith([['scoreBook' => false]])]
	#[TestWith([['viaScoreBook' => false]])]
	#[TestWith([['id' => false]])]
	#[TestWith([['unknownField' => false]])]
	#[TestWith([['composer' => 'false']])]
	#[TestWith([['composer' => 0]])]
	#[TestWith([['composer' => null]])]
	#[TestWith([['composer' => false, 'title' => false]])]
	#[TestWith([['bpm' => 'false']])]
	#[TestWith([['bpm' => 0]])]
	#[TestWith([['bpm' => null]])]
	#[TestWith([['key' => 'true']])]
	#[TestWith([['key' => 1]])]
	#[TestWith([['key' => null]])]
	#[TestWith([['musicalKey' => false]])]
	#[TestWith([['musical_key' => false]])]
	#[TestWith([['BPM' => false]])]
	#[TestWith([['Key' => false]])]
	#[TestWith([['bpm' => false, 'key' => 'false']])]
	#[TestWith([['key' => true, 'unknownField' => false]])]
	public function testPostAvailableScoreFieldsRejectsInvalidSettings(array $fields): void {
		$this->configService->expects($this->never())
			->method('setAvailableScoreFields');

		$this->expectException(OCSBadRequestException::class);

		$this->controller->postAvailableScoreFields($fields);
	}
}
