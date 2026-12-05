<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use InvalidArgumentException;

/**
 * Shared validation for notation titles and optional text.
 */
final class NotationInputValidator {
	public const MAX_TITLE_LENGTH = 160;
	private const MAX_DIATONIC_TRANSPOSITION = 35;
	private const MAX_CHROMATIC_TRANSPOSITION = 48;
	private const MAX_OCTAVE_TRANSPOSITION = 4;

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
	 * @param callable(int): string $message Translated message for an overlong title
	 * @throws InvalidArgumentException If the title exceeds the maximum length
	 */
	public static function validateTitleLength(string $title, callable $message): void {
		if (mb_strlen($title) > self::MAX_TITLE_LENGTH) {
			throw new InvalidArgumentException($message(self::MAX_TITLE_LENGTH));
		}
	}

	/**
	 * Validate a complete transposition object.
	 *
	 * @param array $transposition Input transposition
	 * @param callable(string, list<int>): string $message Translator callback
	 * @return array{diatonic: int, chromatic: int, octave: int} Validated transposition
	 * @throws InvalidArgumentException If keys or values are invalid
	 */
	public static function validateTransposition(array $transposition, callable $message): array {
		$keys = ['diatonic', 'chromatic', 'octave'];
		if (
			count($transposition) !== count($keys)
			|| array_diff(array_keys($transposition), $keys) !== []
			|| array_diff($keys, array_keys($transposition)) !== []
		) {
			throw new InvalidArgumentException($message('Transposition must contain diatonic, chromatic, and octave values', []));
		}
		$diatonic = $transposition['diatonic'] ?? null;
		$chromatic = $transposition['chromatic'] ?? null;
		$octave = $transposition['octave'] ?? null;
		if (!is_int($diatonic) || !is_int($chromatic) || !is_int($octave)) {
			throw new InvalidArgumentException($message('Transposition values must be integers', []));
		}
		if ($diatonic < -self::MAX_DIATONIC_TRANSPOSITION || $diatonic > self::MAX_DIATONIC_TRANSPOSITION) {
			throw new InvalidArgumentException($message('Diatonic transposition must be between -%d and %d', [self::MAX_DIATONIC_TRANSPOSITION, self::MAX_DIATONIC_TRANSPOSITION]));
		}
		if ($chromatic < -self::MAX_CHROMATIC_TRANSPOSITION || $chromatic > self::MAX_CHROMATIC_TRANSPOSITION) {
			throw new InvalidArgumentException($message('Chromatic transposition must be between -%d and %d', [self::MAX_CHROMATIC_TRANSPOSITION, self::MAX_CHROMATIC_TRANSPOSITION]));
		}
		if ($octave < -self::MAX_OCTAVE_TRANSPOSITION || $octave > self::MAX_OCTAVE_TRANSPOSITION) {
			throw new InvalidArgumentException($message('Octave transposition must be between -%d and %d', [self::MAX_OCTAVE_TRANSPOSITION, self::MAX_OCTAVE_TRANSPOSITION]));
		}
		return ['diatonic' => $diatonic, 'chromatic' => $chromatic, 'octave' => $octave];
	}
}
