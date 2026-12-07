<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Policy;

use OCA\OrchestraScoresManager\Policy\PartVariantPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Service\PermissionService;
use PHPUnit\Framework\TestCase;

final class PartVariantPolicyTest extends TestCase {
	public function testReadIsAlwaysAllowedAndWritesFollowEditPermission(): void {
		$permission = $this->createMock(PermissionService::class);
		$permission->method('canCurrentUserEdit')->willReturn(false);
		$policy = new PartVariantPolicy($permission);

		$this->assertTrue($policy->allows(PolicyInterface::ACTION_READ));
		$this->assertFalse($policy->allows(PolicyInterface::ACTION_CREATE));
		$this->assertFalse($policy->allows(PolicyInterface::ACTION_UPDATE));
		$this->assertFalse($policy->allows(PolicyInterface::ACTION_DELETE));
		$this->assertFalse($policy->allows(PolicyInterface::ACTION_SHARE));
		$this->assertFalse($policy->allows('UNKNOWN'));
	}

	public function testWriteActionsAreAllowedForEditors(): void {
		$permission = $this->createMock(PermissionService::class);
		$permission->method('canCurrentUserEdit')->willReturn(true);
		$policy = new PartVariantPolicy($permission);

		$this->assertTrue($policy->allows(PolicyInterface::ACTION_CREATE));
		$this->assertTrue($policy->allows(PolicyInterface::ACTION_UPDATE));
		$this->assertTrue($policy->allows(PolicyInterface::ACTION_DELETE));
		$this->assertTrue($policy->allows(PolicyInterface::ACTION_SHARE));
	}
}
