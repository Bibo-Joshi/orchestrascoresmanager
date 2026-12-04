<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Db;

use OCA\OrchestraScoresManager\Db\PartVariant;
use PHPUnit\Framework\TestCase;

final class PartVariantTest extends TestCase {
	public function testJsonSerializeUsesNestedTransposition(): void {
		$variant = PartVariant::fromParams([
			'partId' => 5,
			'clefId' => 8,
			'transpositionDiatonic' => -2,
			'transpositionChromatic' => -3,
			'transpositionOctave' => 1,
			'notationPresetId' => 13,
			'description' => 'A clarinet',
		]);
		$variant->setId(4);

		$this->assertSame([
			'id' => 4,
			'partId' => 5,
			'clefId' => 8,
			'transposition' => ['diatonic' => -2, 'chromatic' => -3, 'octave' => 1],
			'notationPresetId' => 13,
			'description' => 'A clarinet',
		], $variant->jsonSerialize());
	}
}
