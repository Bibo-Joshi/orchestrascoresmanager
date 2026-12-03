<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Db;

use OCA\OrchestraScoresManager\Db\NotationPreset;
use PHPUnit\Framework\TestCase;

/**
 * Tests custom NotationPreset entity serialization and defaults.
 */
final class NotationPresetTest extends TestCase {
	public function testDefaults(): void {
		$preset = new NotationPreset();

		$this->assertSame(0, $preset->getClefId());
		$this->assertSame(0, $preset->getTranspositionDiatonic());
		$this->assertSame(0, $preset->getTranspositionChromatic());
		$this->assertSame(0, $preset->getTranspositionOctave());
		$this->assertSame('', $preset->getTitle());
		$this->assertNull($preset->getDescription());
	}

	public function testJsonSerializeUsesNestedTransposition(): void {
		$preset = NotationPreset::fromParams([
			'clefId' => 9,
			'transpositionDiatonic' => -2,
			'transpositionChromatic' => -3,
			'transpositionOctave' => 1,
			'title' => 'Clarinet in A',
			'description' => 'Written notation',
		]);
		$preset->setId(7);

		$this->assertSame([
			'id' => 7,
			'clefId' => 9,
			'transposition' => [
				'diatonic' => -2,
				'chromatic' => -3,
				'octave' => 1,
			],
			'title' => 'Clarinet in A',
			'description' => 'Written notation',
		], $preset->jsonSerialize());
	}
}
