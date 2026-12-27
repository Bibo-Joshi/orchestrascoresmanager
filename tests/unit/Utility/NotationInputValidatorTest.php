<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Utility;

use OCA\OrchestraScoresManager\Utility\NotationInputValidator;
use OCP\AppFramework\OCS\OCSBadRequestException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NotationInputValidatorTest extends TestCase {
	public function testAcceptsStandardNotationInputs(): void {
		self::assertSame([12, ['id' => 3, 'octave' => -1, 'line' => null, 'sign' => null, 'title' => null], ['diatonic' => 0, 'chromatic' => -2, 'octave' => 1]], NotationInputValidator::validateTypes(
			12,
			['id' => 3, 'octave' => -1, 'line' => null, 'sign' => null, 'title' => null],
			['diatonic' => 0, 'chromatic' => -2, 'octave' => 1],
		));
	}

	public function testAcceptsStrictVariantClefInputs(): void {
		self::assertSame([null, ['id' => 3, 'octave' => -1, 'line' => null, 'sign' => 'G', 'title' => null], null], NotationInputValidator::validateTypes(
			null,
			['id' => 3, 'octave' => -1, 'line' => null, 'sign' => 'G', 'title' => null],
			null,
			strictClefFields: true,
		));
	}

	public function testAcceptsNullAndEmptyNotationInputs(): void {
		self::assertSame([null, null, null], NotationInputValidator::validateTypes(null, null, null));
		self::assertSame([null, [], []], NotationInputValidator::validateTypes(null, [], []));
	}

	#[DataProvider('invalidStandardInputs')]
	public function testRejectsInvalidStandardInputs(mixed $presetId, mixed $clef, mixed $transposition, string $message): void {
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage($message);

		NotationInputValidator::validateTypes($presetId, $clef, $transposition);
	}

	public static function invalidStandardInputs(): array {
		return [
			'non-integer preset' => ['8', null, null, 'The notation preset ID must be an integer'],
			'non-object clef' => [null, 'G', null, 'The clef must be an object'],
			'non-object transposition' => [null, null, '0', 'The transposition must be an object'],
			'non-integer clef ID' => [null, ['id' => '3'], null, 'The clef value must be an integer'],
			'non-integer clef octave' => [null, ['octave' => '1'], null, 'The clef value must be an integer'],
			'non-integer clef line' => [null, ['line' => '2'], null, 'The clef line must be an integer or null'],
			'non-string clef sign' => [null, ['sign' => 2], null, 'The clef value must be a string or null'],
			'non-string clef title' => [null, ['title' => 2], null, 'The clef value must be a string or null'],
			'non-integer diatonic transposition' => [null, null, ['diatonic' => '0'], 'Transposition values must be integers'],
			'non-integer chromatic transposition' => [null, null, ['chromatic' => '0'], 'Transposition values must be integers'],
			'non-integer octave transposition' => [null, null, ['octave' => '0'], 'Transposition values must be integers'],
		];
	}

	#[DataProvider('invalidStrictClefInputs')]
	public function testRejectsInvalidStrictClefInputs(mixed $clef, string $message): void {
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage($message);

		NotationInputValidator::validateTypes(null, $clef, null, strictClefFields: true);
	}

	public static function invalidStrictClefInputs(): array {
		return [
			'non-integer clef ID' => [['id' => '3'], 'The clef ID must be an integer'],
			'non-integer clef octave' => [['octave' => '1'], 'The clef octave must be an integer'],
			'null clef sign' => [['sign' => null], 'The clef sign must be a string'],
			'non-string clef title' => [['title' => 2], 'The clef title must be a string or null'],
		];
	}
}
