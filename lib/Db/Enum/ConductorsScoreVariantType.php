<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Db\Enum;

/**
 * Supported conductors score variant types.
 */
enum ConductorsScoreVariantType: string {
	case FULL = 'full';
	case CONDENSED = 'condensed';
}
