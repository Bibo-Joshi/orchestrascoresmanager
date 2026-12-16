<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Db;

use OCA\OrchestraScoresManager\Db\Score;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Test cases for the Score entity.
 *
 * Tests only custom functionality: custom setMedleyContents/setGemaIds (with JSON encoding),
 * transient properties (tags, scoreBook), and jsonSerialize with JSON decoding.
 */
final class ScoreTest extends TestCase {
	public static function jsonArrayFieldProvider(): array {
		return [
			'medleyContents with array' => ['medleyContents', ['Piece 1', 'Piece 2', 'Piece 3'], ['Piece 1', 'Piece 2', 'Piece 3']],
			'medleyContents with JSON string' => ['medleyContents', json_encode(['Song A', 'Song B']), ['Song A', 'Song B']],
			'medleyContents with null' => ['medleyContents', null, null],
			'medleyContents with empty string' => ['medleyContents', '', null],
			'titlesShort with array' => ['titlesShort', ['Showman', 'Greatest Showman'], ['Showman', 'Greatest Showman']],
			'titlesShort with JSON string' => ['titlesShort', json_encode(['A', 'B']), ['A', 'B']],
			'titlesShort with null' => ['titlesShort', null, null],
			'titlesShort with empty string' => ['titlesShort', '', null],
			'gemaIds with array' => ['gemaIds', ['GEMA-001', 'GEMA-002', 'GEMA-003'], ['GEMA-001', 'GEMA-002', 'GEMA-003']],
			'gemaIds with JSON string' => ['gemaIds', json_encode(['ID-1', 'ID-2']), ['ID-1', 'ID-2']],
			'gemaIds with null' => ['gemaIds', null, null],
			'gemaIds with empty string' => ['gemaIds', '', null],
		];
	}

	#[DataProvider('jsonArrayFieldProvider')]
	public function testJsonArrayFieldHandling(string $fieldName, mixed $input, mixed $expected): void {
		$score = new Score();
		$setterMethod = 'set' . ucfirst($fieldName);

		$score->$setterMethod($input);

		$json = $score->jsonSerialize();
		if ($expected === null) {
			$this->assertNull($json[$fieldName]);
		} else {
			$this->assertSame($expected, $json[$fieldName]);
		}
	}

	public static function invalidJsonProvider(): array {
		return [
			'titlesShort with invalid JSON' => ['titlesShort', '{"invalid json', 'Failed to decode titlesShort JSON'],
			'medleyContents with invalid JSON' => ['medleyContents', '{"invalid json', 'Failed to decode medleyContents JSON'],
			'gemaIds with invalid JSON' => ['gemaIds', 'not valid json }', 'Failed to decode gemaIds JSON'],
		];
	}

	#[DataProvider('invalidJsonProvider')]
	public function testInvalidJsonThrowsException(string $fieldName, string $invalidJson, string $expectedMessage): void {
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage($expectedMessage);

		$score = new Score();
		$setterMethod = 'set' . ucfirst($fieldName);
		$score->$setterMethod($invalidJson);
		$score->jsonSerialize();
	}

	public static function nonArrayJsonProvider(): array {
		return [
			'titlesShort with string JSON' => ['titlesShort', '"just a string"'],
			'medleyContents with string JSON' => ['medleyContents', '"just a string"'],
			'gemaIds with number JSON' => ['gemaIds', '123'],
		];
	}

	#[DataProvider('nonArrayJsonProvider')]
	public function testNonArrayJsonReturnsNull(string $fieldName, string $jsonValue): void {
		$score = new Score();
		$setterMethod = 'set' . ucfirst($fieldName);

		$score->$setterMethod($jsonValue);

		$json = $score->jsonSerialize();
		$this->assertNull($json[$fieldName]);
	}

	public function testSetMedleyContentsEncodesToJson(): void {
		$score = new Score();
		$score->setMedleyContents(['Piece 1', 'Piece 2']);

		$this->assertSame('["Piece 1","Piece 2"]', $score->getMedleyContents());
	}

	public function testSetGemaIdsEncodesToJson(): void {
		$score = new Score();
		$score->setGemaIds(['GEMA-123', 'GEMA-456']);

		$this->assertSame('["GEMA-123","GEMA-456"]', $score->getGemaIds());
	}

	public function testTagsTransientProperty(): void {
		$score = new Score();
		$tags = ['classical', 'symphony', 'beethoven'];

		$score->setTags($tags);

		$this->assertSame($tags, $score->getTags());
	}

	public function testTagsAreNullByDefault(): void {
		$score = new Score();

		$this->assertNull($score->getTags());
	}

	public function testTagsCanBeSetToNull(): void {
		$score = new Score();
		$score->setTags(['tag1', 'tag2']);
		$score->setTags(null);

		$this->assertNull($score->getTags());
	}

	public function testTagsAreConvertedToStrings(): void {
		$score = new Score();
		$score->setTags([1, 2, 'three']);

		$expected = ['1', '2', 'three'];
		$this->assertSame($expected, $score->getTags());
	}

	public function testScoreBookTransientProperty(): void {
		$score = new Score();
		$scoreBookInfo = ['id' => 5, 'index' => 3];

		$score->setScoreBook($scoreBookInfo);

		$this->assertSame($scoreBookInfo, $score->getScoreBook());
	}

	public function testScoreBookIsNullByDefault(): void {
		$score = new Score();

		$this->assertNull($score->getScoreBook());
	}

	public function testScoreBookCanBeSetToNull(): void {
		$score = new Score();
		$score->setScoreBook(['id' => 5, 'index' => 3]);
		$score->setScoreBook(null);

		$this->assertNull($score->getScoreBook());
	}

	public function testJsonSerializeWithAllFields(): void {
		$score = new Score();
		$score->setId(1);
		$score->setTitle('Complete Score');
		$score->setTitlesShort(['CS', 'Complete']);
		$score->setComposer('Composer Name');
		$score->setArranger('Arranger Name');
		$score->setPublisher('Publisher Name');
		$score->setYear(2024);
		$score->setDifficulty(4.0);
		$score->setMedleyContents(['Song 1', 'Song 2']);
		$score->setDefects('Some defects');
		$score->setPhysicalCopiesStatus('Good');
		$score->setDigitalStatus('Available');
		$score->setGemaIds(['GEMA-123', 'GEMA-456']);
		$score->setDuration(450);
		$score->setBpm(132);
		$score->setKey(['fifth' => 6, 'mode' => 'major']);
		$score->setTags(['tag1', 'tag2']);
		$score->setScoreBook(['id' => 10, 'index' => 5]);

		$json = $score->jsonSerialize();

		$this->assertSame(1, $json['id']);
		$this->assertSame('Complete Score', $json['title']);
		$this->assertSame(['CS', 'Complete'], $json['titlesShort']);
		$this->assertSame('Composer Name', $json['composer']);
		$this->assertSame('Arranger Name', $json['arranger']);
		$this->assertSame('Publisher Name', $json['publisher']);
		$this->assertSame(2024, $json['year']);
		$this->assertSame(4.0, $json['difficulty']);
		$this->assertSame(['Song 1', 'Song 2'], $json['medleyContents']);
		$this->assertSame('Some defects', $json['defects']);
		$this->assertSame('Good', $json['physicalCopiesStatus']);
		$this->assertSame('Available', $json['digitalStatus']);
		$this->assertSame(['GEMA-123', 'GEMA-456'], $json['gemaIds']);
		$this->assertSame(450, $json['duration']);
		$this->assertSame(132, $json['bpm']);
		$this->assertSame(['fifth' => 6, 'mode' => 'major'], $json['key']);
		$this->assertArrayNotHasKey('musicalKey', $json);
		$this->assertArrayNotHasKey('musical_key', $json);
		$this->assertSame(['tag1', 'tag2'], $json['tags']);
		$this->assertSame(['id' => 10, 'index' => 5], $json['scoreBook']);
	}

	public function testJsonSerializeWithMinimalFields(): void {
		$score = new Score();
		$score->setId(1);
		$score->setTitle('Minimal Score');

		$json = $score->jsonSerialize();

		$this->assertSame(1, $json['id']);
		$this->assertSame('Minimal Score', $json['title']);
		$this->assertNull($json['titlesShort']);
		$this->assertNull($json['composer']);
		$this->assertNull($json['arranger']);
		$this->assertNull($json['publisher']);
		$this->assertNull($json['year']);
		$this->assertNull($json['difficulty']);
		$this->assertNull($json['medleyContents']);
		$this->assertNull($json['defects']);
		$this->assertNull($json['physicalCopiesStatus']);
		$this->assertNull($json['digitalStatus']);
		$this->assertNull($json['gemaIds']);
		$this->assertNull($json['duration']);
		$this->assertNull($json['bpm']);
		$this->assertNull($json['key']);
		$this->assertSame([], $json['tags']);
		$this->assertNull($json['scoreBook']);
	}

	public function testSetKeyEncodesToJson(): void {
		$score = new Score();
		$score->setKey(['fifth' => 6, 'mode' => 'major']);

		$this->assertSame('{"fifth":6,"mode":"major"}', $score->getMusicalKey());
	}

	public function testMetadataHydrationFromDatabase(): void {
		$score = Score::fromRow([
			'id' => 1,
			'title' => 'Database Score',
			'bpm' => '132',
			'musical_key' => '{"fifth":-6,"mode":"major"}',
		]);

		$this->assertSame(132, $score->getBpm());
		$this->assertSame('{"fifth":-6,"mode":"major"}', $score->getMusicalKey());
		$this->assertSame(['fifth' => -6, 'mode' => 'major'], $score->jsonSerialize()['key']);
		$this->assertSame([], $score->getUpdatedFields());
	}

	public function testMetadataCanBeSetFromParams(): void {
		$score = Score::fromParams([
			'bpm' => 96,
			'key' => ['fifth' => 8, 'mode' => 'minor'],
		]);

		$this->assertSame(96, $score->getBpm());
		$this->assertSame(['fifth' => 8, 'mode' => 'minor'], $score->jsonSerialize()['key']);
	}

	public function testMetadataCanBeCleared(): void {
		$score = new Score();
		$score->setBpm(132);
		$score->setKey(['fifth' => 6, 'mode' => 'major']);
		$score->resetUpdatedFields();

		$score->setBpm(null);
		$score->setKey(null);

		$this->assertNull($score->getBpm());
		$this->assertNull($score->getMusicalKey());
		$this->assertNull($score->jsonSerialize()['key']);
		$this->assertArrayHasKey('bpm', $score->getUpdatedFields());
		$this->assertArrayHasKey('musicalKey', $score->getUpdatedFields());
	}

	public function testMusicalKeyColumnMapping(): void {
		$score = new Score();

		$this->assertSame('musicalKey', $score->columnToProperty('musical_key'));
		$this->assertSame('musical_key', $score->propertyToColumn('musicalKey'));
	}

	public function testEnharmonicKeysRemainDistinct(): void {
		$score = new Score();

		$score->setKey(['fifth' => 6, 'mode' => 'major']);
		$sharpKey = $score->getMusicalKey();

		$score->setKey(['fifth' => -6, 'mode' => 'major']);

		$this->assertNotSame($sharpKey, $score->getMusicalKey());
	}

	public function testJsonSerializeWithNullTransientProperties(): void {
		$score = new Score();
		$score->setId(1);
		$score->setTitle('Score Without Transients');
		$score->setTags(null);
		$score->setScoreBook(null);

		$json = $score->jsonSerialize();

		$this->assertSame([], $json['tags']);
		$this->assertNull($json['scoreBook']);
	}
}
