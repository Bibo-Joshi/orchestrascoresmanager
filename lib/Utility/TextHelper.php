<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Utility;

/**
 * Generic helpers for normalizing user-provided text.
 */
final class TextHelper {
	/**
	 * Trim nullable text and map an empty value to null.
	 *
	 * @param string|null $value Input text
	 * @return string|null Normalized text
	 */
	public static function normalize(?string $value): ?string {
		if ($value === null) {
			return null;
		}

		$value = trim($value);
		return $value === '' ? null : $value;
	}
}
