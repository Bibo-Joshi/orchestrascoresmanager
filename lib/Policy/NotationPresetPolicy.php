<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Policy;

use OCA\OrchestraScoresManager\Service\PermissionService;

/**
 * Authorization policy for notation presets.
 */
class NotationPresetPolicy implements PolicyInterface {
	/**
	 * Create the notation preset policy.
	 *
	 * @param PermissionService $permissionService User permission service
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(
		private readonly PermissionService $permissionService,
	) {
	}

	/**
	 * Determine whether the current user may perform an action on a preset.
	 *
	 * @param string $action Policy action
	 * @param object|null $subject Optional entity
	 * @return bool Whether the action is allowed
	 */
	public function allows(string $action, ?object $subject = null): bool {
		return match ($action) {
			self::ACTION_CREATE, self::ACTION_UPDATE, self::ACTION_DELETE, self::ACTION_SHARE => $this->permissionService->canCurrentUserEdit(),
			self::ACTION_READ => true,
			default => false,
		};
	}
}
