<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Db;

use OCA\OrchestraScoresManager\Db\ConductorsScore;
use PHPUnit\Framework\TestCase;

final class ConductorsScoreTest extends TestCase {
	public function testDefaults(): void {
		$entity = new ConductorsScore();
		$this->assertSame(0, $entity->getScoreId());
		$this->assertSame('', $entity->getType());
		$this->assertNull($entity->getDescription());
	}

	public function testFromParams(): void {
		$entity = ConductorsScore::fromParams([
			'scoreId' => 7,
			'type' => 'condensed',
			'description' => 'For rehearsal',
		]);

		$this->assertSame(7, $entity->getScoreId());
		$this->assertSame('condensed', $entity->getType());
		$this->assertSame('For rehearsal', $entity->getDescription());
	}

	public function testJsonSerialize(): void {
		$entity = ConductorsScore::fromParams([
			'scoreId' => 42,
			'type' => 'full',
			'description' => null,
		]);
		$entity->setId(3);

		$this->assertSame([
			'id' => 3,
			'scoreId' => 42,
			'type' => 'full',
			'description' => null,
		], $entity->jsonSerialize());
	}
}
