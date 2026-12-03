<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Policy;

use OCA\OrchestraScoresManager\Policy\NotationPresetPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Service\PermissionService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for NotationPresetPolicy.
 */
final class NotationPresetPolicyTest extends TestCase {
	private PermissionService $permissionService;
	private NotationPresetPolicy $policy;

	protected function setUp(): void {
		parent::setUp();
		$this->permissionService = $this->createMock(PermissionService::class);
		$this->policy = new NotationPresetPolicy($this->permissionService);
	}

	/**
	 * @param string $action Action being checked
	 * @param bool|null $canEdit Whether the user can edit
	 * @param bool $expected Expected policy result
	 */
	#[DataProvider('allowsProvider')]
	public function testAllows(string $action, ?bool $canEdit, bool $expected): void {
		if ($canEdit === null) {
			$this->permissionService->expects($this->never())->method('canCurrentUserEdit');
		} else {
			$this->permissionService->expects($this->once())->method('canCurrentUserEdit')->willReturn($canEdit);
		}
		$this->assertSame($expected, $this->policy->allows($action));
	}

	/**
	 * @return array<string, array{string, bool|null, bool}>
	 */
	public static function allowsProvider(): array {
		return [
			'read is public' => [PolicyInterface::ACTION_READ, null, true],
			'create requires edit access' => [PolicyInterface::ACTION_CREATE, true, true],
			'create denied without edit access' => [PolicyInterface::ACTION_CREATE, false, false],
			'update requires edit access' => [PolicyInterface::ACTION_UPDATE, true, true],
			'delete requires edit access' => [PolicyInterface::ACTION_DELETE, false, false],
			'share requires edit access' => [PolicyInterface::ACTION_SHARE, true, true],
			'unknown action denied' => ['UNKNOWN', null, false],
		];
	}
}
