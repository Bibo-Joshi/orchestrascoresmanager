<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Db;

use OCA\OrchestraScoresManager\Db\Part;
use PHPUnit\Framework\TestCase;

final class PartTest extends TestCase {
	public function testJsonSerializeUsesApiFieldNames(): void {
		$part = Part::fromParams([
			'scoreId' => 12,
			'title' => 'Clarinet',
			'description' => 'B-flat',
		]);
		$part->setId(3);

		$this->assertSame([
			'id' => 3,
			'scoreId' => 12,
			'title' => 'Clarinet',
			'description' => 'B-flat',
		], $part->jsonSerialize());
	}
}
