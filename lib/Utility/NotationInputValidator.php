<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Utility;

use OCP\AppFramework\OCS\OCSBadRequestException;

/**
 * Validate raw notation inputs received by API controllers.
 */
final class NotationInputValidator {
	/**
	 * Validate notation input types before passing them to typed services.
	 *
	 * @param mixed $notationPresetId Preset identifier input
	 * @param mixed $clef Clef input
	 * @param mixed $transposition Transposition input
	 * @param bool $strictClefFields Use the field-specific validation behavior of the variant PATCH endpoint
	 * @return array{?int, array<array-key, mixed>|null, array<array-key, mixed>|null} Unchanged values narrowed only to service parameter types
	 * @throws OCSBadRequestException If a notation field has an invalid type
	 */
	public static function validateTypes(
		mixed $notationPresetId,
		mixed $clef,
		mixed $transposition,
		bool $strictClefFields = false,
	): array {
		if ($notationPresetId !== null && !is_int($notationPresetId)) {
			throw new OCSBadRequestException('The notation preset ID must be an integer');
		}
		if ($clef !== null && !is_array($clef)) {
			throw new OCSBadRequestException('The clef must be an object');
		}
		if ($transposition !== null && !is_array($transposition)) {
			throw new OCSBadRequestException('The transposition must be an object');
		}
		if (is_array($clef)) {
			if ($strictClefFields) {
				if (array_key_exists('id', $clef) && !is_int($clef['id'])) {
					throw new OCSBadRequestException('The clef ID must be an integer');
				}
				if (array_key_exists('octave', $clef) && !is_int($clef['octave'])) {
					throw new OCSBadRequestException('The clef octave must be an integer');
				}
			} else {
				foreach (['id', 'octave'] as $key) {
					if (array_key_exists($key, $clef) && !is_int($clef[$key])) {
						throw new OCSBadRequestException('The clef value must be an integer');
					}
				}
			}
			if (array_key_exists('line', $clef) && $clef['line'] !== null && !is_int($clef['line'])) {
				throw new OCSBadRequestException('The clef line must be an integer or null');
			}
			if ($strictClefFields) {
				if (array_key_exists('sign', $clef) && !is_string($clef['sign'])) {
					throw new OCSBadRequestException('The clef sign must be a string');
				}
				if (array_key_exists('title', $clef) && $clef['title'] !== null && !is_string($clef['title'])) {
					throw new OCSBadRequestException('The clef title must be a string or null');
				}
			} else {
				foreach (['sign', 'title'] as $key) {
					if (array_key_exists($key, $clef) && $clef[$key] !== null && !is_string($clef[$key])) {
						throw new OCSBadRequestException('The clef value must be a string or null');
					}
				}
			}
		}
		if (is_array($transposition)) {
			foreach (['diatonic', 'chromatic', 'octave'] as $key) {
				if (array_key_exists($key, $transposition) && !is_int($transposition[$key])) {
					throw new OCSBadRequestException('Transposition values must be integers');
				}
			}
		}

		return [$notationPresetId, $clef, $transposition];
	}
}
