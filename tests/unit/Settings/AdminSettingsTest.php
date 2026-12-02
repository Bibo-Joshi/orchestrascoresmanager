<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Settings;

use OCA\OrchestraScoresManager\Service\ConfigService;
use OCA\OrchestraScoresManager\Settings\AdminSettings;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class AdminSettingsTest extends TestCase {
	#[TestWith([[]])]
	#[TestWith([['composer' => true, 'duration' => false]])]
	public function testGetForm(array $fields): void {
		$groups = ['editors'];

		$configService = $this->createMock(ConfigService::class);
		$configService->expects($this->once())
			->method('getAllowedEditGroups')
			->willReturn($groups);
		$configService->expects($this->once())
			->method('getAvailableScoreFields')
			->willReturn($fields);

		$initialStateService = $this->createMock(IInitialState::class);
		$initialStates = [];

		$initialStateService->expects($this->exactly(2))
			->method('provideInitialState')
			->willReturnCallback(function ($key, $value) use (&$initialStates) {
				$initialStates[$key] = $value;
			});

		$settings = new AdminSettings($configService, $initialStateService);

		$response = $settings->getForm();

		$this->assertInstanceOf(TemplateResponse::class, $response);
		$this->assertSame([
			'allowed_groups' => $groups,
			'available_score_fields' => $fields,
		], $initialStates);
	}

	public function testGetSection(): void {
		$settings = new AdminSettings(
			$this->createMock(ConfigService::class),
			$this->createMock(IInitialState::class),
		);

		$this->assertSame('orchestrascoresmanager', $settings->getSection());
	}

	public function testGetPriority(): void {
		$settings = new AdminSettings(
			$this->createMock(ConfigService::class),
			$this->createMock(IInitialState::class),
		);

		$this->assertSame(50, $settings->getPriority());
	}
}
