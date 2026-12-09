<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Policy;

use OCA\OrchestraScoresManager\Policy\ConductorsScorePolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Service\PermissionService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConductorsScorePolicyTest extends TestCase {
	#[DataProvider('allowsProvider')]
	public function testAllows(string $action, bool $canEdit, bool $expected): void {
		$permissionService = $this->createMock(PermissionService::class);
		$permissionService->method('canCurrentUserEdit')->willReturn($canEdit);
		$policy = new ConductorsScorePolicy($permissionService);

		$this->assertSame($expected, $policy->allows($action));
	}

	public static function allowsProvider(): array {
		return [
			'create denied' => [PolicyInterface::ACTION_CREATE, false, false],
			'create allowed' => [PolicyInterface::ACTION_CREATE, true, true],
			'read is public' => [PolicyInterface::ACTION_READ, false, true],
			'update denied' => [PolicyInterface::ACTION_UPDATE, false, false],
			'delete denied' => [PolicyInterface::ACTION_DELETE, false, false],
			'share allowed' => [PolicyInterface::ACTION_SHARE, true, true],
			'unknown denied' => ['UNKNOWN', true, false],
		];
	}
}
