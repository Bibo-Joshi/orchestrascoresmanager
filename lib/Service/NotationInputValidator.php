<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use InvalidArgumentException;
use OCP\IL10N;

/**
 * Shared validation for notation titles and optional text.
 */
final class NotationInputValidator {
	public const MAX_TITLE_LENGTH = 160;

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

	/**
	 * Reject text longer than the shared title limit.
	 *
	 * @param string $title Title to validate
	 * @param IL10N $l Localization service
	 * @param non-empty-string $message Translation message for an overlong title
	 * @throws InvalidArgumentException If the title exceeds the maximum length
	 */
	public static function validateTitleLength(string $title, IL10N $l, string $message): void {
		if (mb_strlen($title) > self::MAX_TITLE_LENGTH) {
			throw new InvalidArgumentException($l->t($message, [self::MAX_TITLE_LENGTH]));
		}
	}
}
