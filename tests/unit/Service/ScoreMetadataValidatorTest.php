<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Service\ScoreMetadataValidator;
use OCP\IL10N;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ScoreMetadataValidatorTest extends TestCase {

	private function createLocalizationStub(): IL10N {
		$l = $this->createStub(IL10N::class);
		$l->method('t')->willReturnCallback(
			static fn (string $message, array $parameters = []): string => vsprintf($message, $parameters)
		);

		return $l;
	}

	public static function validBpmProvider(): array {
		return [
			'null' => [null],
			'minimum' => [40],
			'medium' => [132],
			'maximum' => [280],
		];
	}

	#[DataProvider('validBpmProvider')]
	public function testValidBpm(?int $bpm): void {
		$this->assertSame(
			$bpm,
			ScoreMetadataValidator::validateBpm($bpm, $this->createLocalizationStub())
		);
	}

	public static function invalidBpmProvider(): array {
		return [
			'below minimum' => [39],
			'above maximum' => [281],
			'zero' => [0],
			'negative' => [-120],
			'decimal' => [132.5],
			'integral float' => [132.0],
			'numeric string' => ['132'],
			'empty string' => [''],
			'text' => ['Allegro'],
			'boolean true' => [true],
			'boolean false' => [false],
			'empty array' => [[]],
			'array' => [[132]],
			'object' => [(object)['bpm' => 132]],
			'infinity' => [INF],
			'not a number' => [NAN],
		];
	}

	#[DataProvider('invalidBpmProvider')]
	public function testInvalidBpm(mixed $bpm): void {
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('BPM must be an integer between 40 and 280');

		ScoreMetadataValidator::validateBpm($bpm, $this->createLocalizationStub());
	}

	public static function validKeyProvider(): array {
		$cases = ['null' => [null]];

		for ($fifth = -7; $fifth <= 8; $fifth++) {
			foreach (['major', 'minor'] as $mode) {
				$cases["$fifth $mode"] = [
					['fifth' => $fifth, 'mode' => $mode],
				];
			}
		}

		return $cases;
	}

	#[DataProvider('validKeyProvider')]
	public function testValidKey(?array $key): void {
		$this->assertSame(
			$key,
			ScoreMetadataValidator::validateKey($key, $this->createLocalizationStub())
		);
	}

	public static function invalidKeyProvider(): array {
		return [
			'empty array' => [[], 'Musical key must contain fifth and mode values'],
			'empty object' => [(object)[], 'Musical key must contain fifth and mode values'],
			'list' => [[2, 'major'], 'Musical key must contain fifth and mode values'],
			'string' => ['Fis-Dur', 'Musical key must contain fifth and mode values'],
			'empty string' => ['', 'Musical key must contain fifth and mode values'],
			'JSON string' => ['{"fifth":2,"mode":"major"}', 'Musical key must contain fifth and mode values'],
			'integer' => [2, 'Musical key must contain fifth and mode values'],
			'boolean' => [true, 'Musical key must contain fifth and mode values'],
			'missing mode' => [['fifth' => 2], 'Musical key must contain fifth and mode values'],
			'missing fifth' => [['mode' => 'major'], 'Musical key must contain fifth and mode values'],
			'wrong property' => [['fifths' => 2, 'mode' => 'major'], 'Musical key must contain fifth and mode values'],
			'extra property' => [['fifth' => 2, 'mode' => 'major', 'name' => 'D'], 'Musical key must contain fifth and mode values'],
			'fifth below minimum' => [['fifth' => -8, 'mode' => 'major'], 'Musical key fifth must be an integer between -7 and 8'],
			'fifth above maximum' => [['fifth' => 9, 'mode' => 'minor'], 'Musical key fifth must be an integer between -7 and 8'],
			'fifth decimal' => [['fifth' => 2.5, 'mode' => 'major'], 'Musical key fifth must be an integer between -7 and 8'],
			'fifth integral float' => [['fifth' => 2.0, 'mode' => 'major'], 'Musical key fifth must be an integer between -7 and 8'],
			'fifth numeric string' => [['fifth' => '2', 'mode' => 'major'], 'Musical key fifth must be an integer between -7 and 8'],
			'fifth boolean' => [['fifth' => true, 'mode' => 'major'], 'Musical key fifth must be an integer between -7 and 8'],
			'fifth null' => [['fifth' => null, 'mode' => 'major'], 'Musical key fifth must be an integer between -7 and 8'],
			'fifth array' => [['fifth' => [2], 'mode' => 'major'], 'Musical key fifth must be an integer between -7 and 8'],
			'mode uppercase' => [['fifth' => 2, 'mode' => 'Major'], 'Musical key mode must be major or minor'],
			'mode unsupported' => [['fifth' => 2, 'mode' => 'dorian'], 'Musical key mode must be major or minor'],
			'mode empty' => [['fifth' => 2, 'mode' => ''], 'Musical key mode must be major or minor'],
			'mode whitespace' => [['fifth' => 2, 'mode' => 'major '], 'Musical key mode must be major or minor'],
			'mode integer' => [['fifth' => 2, 'mode' => 1], 'Musical key mode must be major or minor'],
			'mode boolean' => [['fifth' => 2, 'mode' => false], 'Musical key mode must be major or minor'],
			'mode null' => [['fifth' => 2, 'mode' => null], 'Musical key mode must be major or minor'],
			'mode array' => [['fifth' => 2, 'mode' => ['major']], 'Musical key mode must be major or minor'],
		];
	}

	#[DataProvider('invalidKeyProvider')]
	public function testInvalidKey(mixed $key, string $message): void {
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage($message);

		ScoreMetadataValidator::validateKey($key, $this->createLocalizationStub());
	}

	public function testKeyPropertyOrderIsCanonical(): void {
		$key = ['mode' => 'minor', 'fifth' => 8];

		$this->assertSame(
			['fifth' => 8, 'mode' => 'minor'],
			ScoreMetadataValidator::validateKey($key, $this->createLocalizationStub())
		);
	}

	public static function localizedValidationErrorProvider(): array {
		return [
			'invalid BPM' => [
				'bpm',
				281,
				'BPM must be an integer between %d and %d',
				[40, 280],
			],
			'invalid key structure' => [
				'key',
				[],
				'Musical key must contain fifth and mode values',
				[],
			],
			'invalid fifth' => [
				'key',
				['fifth' => 9, 'mode' => 'major'],
				'Musical key fifth must be an integer between %d and %d',
				[-7, 8],
			],
			'invalid mode' => [
				'key',
				['fifth' => 0, 'mode' => 'dorian'],
				'Musical key mode must be major or minor',
				[],
			],
		];
	}

	#[DataProvider('localizedValidationErrorProvider')]
	public function testValidationUsesLocalization(
		string $field,
		mixed $value,
		string $message,
		array $parameters,
	): void {
		$l = $this->createMock(IL10N::class);
		$l->expects($this->once())
			->method('t')
			->with($message, $parameters)
			->willReturn('Translated validation error');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Translated validation error');

		if ($field === 'bpm') {
			ScoreMetadataValidator::validateBpm($value, $l);
		} else {
			ScoreMetadataValidator::validateKey($value, $l);
		}
	}
}
