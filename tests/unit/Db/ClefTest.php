<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Db;

use OCA\OrchestraScoresManager\Db\Clef;
use PHPUnit\Framework\TestCase;

/**
 * Tests custom Clef entity serialization and defaults.
 */
final class ClefTest extends TestCase {
	public function testDefaults(): void {
		$clef = new Clef();

		$this->assertSame('', $clef->getSign());
		$this->assertNull($clef->getLine());
		$this->assertSame(0, $clef->getOctave());
		$this->assertNull($clef->getTitle());
	}

	public function testFromParamsAndJsonSerialize(): void {
		$clef = Clef::fromParams([
			'sign' => 'G',
			'line' => 2,
			'octave' => -1,
			'title' => 'French violin',
		]);
		$clef->setId(4);

		$this->assertSame([
			'id' => 4,
			'sign' => 'G',
			'line' => 2,
			'octave' => -1,
			'title' => 'French violin',
		], $clef->jsonSerialize());
	}
}
