<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Policy;

use OCA\OrchestraScoresManager\Service\PermissionService;

/**
 * Authorization policy for part variants.
 */
class PartVariantPolicy implements PolicyInterface {
	/**
	 * Create the variant policy.
	 *
	 * @param PermissionService $permissionService Current user's permission service
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(
		private readonly PermissionService $permissionService,
	) {
	}

	/**
	 * Decide whether the current user may perform an action on a variant.
	 *
	 * @param string $action Action being authorized
	 * @param object|null $subject Optional variant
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
