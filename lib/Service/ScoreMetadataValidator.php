<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use InvalidArgumentException;
use OCP\IL10N;

/**
 * Validation for optional score tempo and musical key metadata.
 */
final class ScoreMetadataValidator {
	public const MIN_BPM = 40;
	public const MAX_BPM = 280;
	public const MIN_FIFTH = -7;
	public const MAX_FIFTH = 8;

	/**
	 * Validate an optional tempo in beats per minute.
	 *
	 * @param mixed $bpm Input tempo
	 * @param IL10N $l Localization service
	 * @return int|null Validated tempo
	 * @throws InvalidArgumentException If the tempo is invalid
	 */
	public static function validateBpm(mixed $bpm, IL10N $l): ?int {
		if ($bpm === null) {
			return null;
		}

		if (!is_int($bpm) || $bpm < self::MIN_BPM || $bpm > self::MAX_BPM) {
			throw new InvalidArgumentException($l->t('BPM must be an integer between %d and %d', [self::MIN_BPM, self::MAX_BPM]));
		}

		return $bpm;
	}

	/**
	 * Validate an optional musical key in concert pitch.
	 *
	 * @param mixed $key Input musical key
	 * @param IL10N $l Localization service
	 * @return array{fifth: int, mode: 'major'|'minor'}|null Validated musical key
	 * @throws InvalidArgumentException If the musical key is invalid
	 */
	public static function validateKey(mixed $key, IL10N $l): ?array {
		if ($key === null) {
			return null;
		}

		if (
			!is_array($key)
			|| count($key) !== 2
			|| !array_key_exists('fifth', $key)
			|| !array_key_exists('mode', $key)
		) {
			throw new InvalidArgumentException($l->t('Musical key must contain fifth and mode values', []));
		}

		$fifth = $key['fifth'];
		$mode = $key['mode'];

		if (!is_int($fifth) || $fifth < self::MIN_FIFTH || $fifth > self::MAX_FIFTH) {
			throw new InvalidArgumentException($l->t('Musical key fifth must be an integer between %d and %d', [self::MIN_FIFTH, self::MAX_FIFTH]));
		}

		if ($mode !== 'major' && $mode !== 'minor') {
			throw new InvalidArgumentException($l->t('Musical key mode must be major or minor', []));
		}

		return ['fifth' => $fifth, 'mode' => $mode];
	}
}
