<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Db\Enum;

enum ClefSign: string {
	case G = 'G';
	case C = 'C';
	case F = 'F';
	case PERCUSSION = 'percussion';
	case TAB = 'TAB';
}
