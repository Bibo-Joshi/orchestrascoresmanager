<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\ClefMapper;
use OCA\OrchestraScoresManager\Policy\ClefPolicy;
use OCA\OrchestraScoresManager\Service\AuthorizationService;
use OCA\OrchestraScoresManager\Service\ClefService;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\IL10N;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for ClefService.
 */
final class ClefServiceTest extends TestCase {
	private ClefMapper $clefMapper;
	private AuthorizationService $authorizationService;
	private ClefPolicy $clefPolicy;
	private ClefService $service;

	protected function setUp(): void {
		parent::setUp();
		$this->clefMapper = $this->createMock(ClefMapper::class);
		$this->authorizationService = $this->createMock(AuthorizationService::class);
		$this->clefPolicy = $this->createMock(ClefPolicy::class);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text, array $parameters = []): string => vsprintf($text, $parameters));
		$this->service = new ClefService($this->clefMapper, $this->authorizationService, $this->clefPolicy, $l10n);
	}

	public function testCreateReusesIdenticalClef(): void {
		$existing = Clef::fromParams(['sign' => 'G', 'line' => 2, 'octave' => 0, 'title' => 'Violin']);
		$this->clefMapper->expects($this->once())->method('findByNotation')->with('G', 2, 0, 'Violin')->willReturn($existing);
		$this->clefMapper->expects($this->never())->method('insert');

		$this->assertSame($existing, $this->service->createClef(' G ', 2, 0, ' Violin '));
	}

	public function testCreateAllowsDifferentTitlesForSameNotation(): void {
		$this->clefMapper->expects($this->once())->method('findByNotation')->with('G', 2, 0, 'Viola')->willReturn(null);
		$this->clefMapper->expects($this->once())
			->method('insert')
			->with($this->callback(static fn (Clef $clef): bool => $clef->getSign() === 'G'
				&& $clef->getLine() === 2
				&& $clef->getTitle() === 'Viola'))
			->willReturnArgument(0);

		$created = $this->service->createClef('G', 2, 0, 'Viola');

		$this->assertSame('Viola', $created->getTitle());
	}

	public function testFindAndGetClefSerializeEntity(): void {
		$clef = Clef::fromParams(['sign' => 'F', 'line' => 4, 'octave' => -1, 'title' => 'Bass']);
		$clef->setId(9);
		$this->clefMapper->expects($this->exactly(2))->method('find')->with(9)->willReturn($clef);

		$this->assertSame($clef, $this->service->findClefEntity(9));
		$this->assertSame($clef->jsonSerialize(), $this->service->getClefById(9));
	}

	#[DataProvider('missingClefExceptionProvider')]
	public function testFindClefEntityTranslatesMissingRows(\Throwable $exception): void {
		$this->clefMapper->method('find')->willThrowException($exception);

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Clef not found');
		$this->service->findClefEntity(999);
	}

	/**
	 * @return array<string, array{\Throwable}>
	 */
	public static function missingClefExceptionProvider(): array {
		return [
			'not found' => [new DoesNotExistException('missing')],
			'multiple rows' => [new MultipleObjectsReturnedException('multiple')],
		];
	}

	public function testGetAllClefsSerializesEveryRow(): void {
		$clef = Clef::fromParams(['sign' => 'C', 'line' => 3, 'octave' => 0, 'title' => null]);
		$clef->setId(1);
		$this->clefMapper->expects($this->once())->method('findAll')->willReturn([$clef]);

		$this->assertSame([$clef->jsonSerialize()], $this->service->getAllClefs());
	}

	#[DataProvider('supportedClefProvider')]
	public function testCreateAcceptsEverySupportedSign(string $sign, ?int $line): void {
		$this->clefMapper->expects($this->once())->method('findByNotation')->with($sign, $line, 0, null)->willReturn(null);
		$this->clefMapper->expects($this->once())->method('insert')->willReturnArgument(0);

		$created = $this->service->createClef($sign, $line);

		$this->assertSame($sign, $created->getSign());
	}

	/**
	 * @return array<string, array{string, int|null}>
	 */
	public static function supportedClefProvider(): array {
		return [
			'G' => ['G', 2],
			'C' => ['C', 3],
			'F' => ['F', 4],
			'percussion' => ['percussion', null],
			'TAB' => ['TAB', null],
		];
	}

	#[DataProvider('invalidClefProvider')]
	public function testCreateRejectsInvalidNotation(string $sign, ?int $line, int $octave, ?string $title, string $message): void {
		$this->clefMapper->expects($this->never())->method('insert');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage($message);

		$this->service->createClef($sign, $line, $octave, $title);
	}

	/**
	 * @return array<string, array{string, int|null, int, string|null, string}>
	 */
	public static function invalidClefProvider(): array {
		return [
			'unsupported sign' => ['X', null, 0, null, 'Unsupported clef sign "X"'],
			'G clef line required' => ['G', null, 0, null, 'require a line between 1 and 5'],
			'G clef line too low' => ['G', 0, 0, null, 'require a line between 1 and 5'],
			'G clef line too high' => ['G', 6, 0, null, 'require a line between 1 and 5'],
			'C clef line too high' => ['C', 6, 0, null, 'require a line between 1 and 5'],
			'F clef line too low' => ['F', 0, 0, null, 'require a line between 1 and 5'],
			'percussion cannot have line' => ['percussion', 1, 0, null, 'must not have a line'],
			'TAB cannot have line' => ['TAB', 5, 0, null, 'must not have a line'],
			'octave too low' => ['G', 2, -3, null, 'octave must be between -2 and 2'],
			'octave too high' => ['G', 2, 3, null, 'octave must be between -2 and 2'],
			'title too long' => ['G', 2, 0, str_repeat('x', 161), 'title must not be longer than 160 characters'],
		];
	}

	public function testResolveClefExistingId(): void {
		$clef = new Clef();
		$clef->setId(4);
		$this->clefMapper->expects($this->once())->method('find')->with(4)->willReturn($clef);

		$this->assertSame($clef, $this->service->resolveClef(['id' => 4]));
	}

	public function testCreateClefNormalizesEmptyTitleToNull(): void {
		$this->clefMapper->expects($this->once())->method('findByNotation')->with('percussion', null, 0, null)->willReturn(null);
		$this->clefMapper->expects($this->once())
			->method('insert')
			->with($this->callback(static fn (Clef $clef): bool => $clef->getTitle() === null))
			->willReturnArgument(0);

		$this->assertNull($this->service->createClef('percussion', title: '  ')->getTitle());
	}

	public function testResolveClefRejectsUnknownId(): void {
		$this->clefMapper->expects($this->once())
			->method('find')
			->with(999)
			->willThrowException(new DoesNotExistException('missing'));

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Clef not found');
		$this->service->resolveClef(['id' => 999]);
	}

	public function testResolveClefRejectsMultipleRowsForId(): void {
		$this->clefMapper->method('find')
			->willThrowException(new MultipleObjectsReturnedException('multiple'));

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Clef not found');
		$this->service->resolveClef(['id' => 999]);
	}

	public function testResolveClefCreatesNewNotation(): void {
		$this->clefMapper->expects($this->once())->method('findByNotation')->with('percussion', null, 0, null)->willReturn(null);
		$this->clefMapper->expects($this->once())->method('insert')->willReturnArgument(0);

		$clef = $this->service->resolveClef(['sign' => 'percussion']);

		$this->assertSame('percussion', $clef->getSign());
		$this->assertNull($clef->getLine());
	}

	#[DataProvider('invalidResolveInputProvider')]
	public function testResolveClefRejectsMalformedInput(array $input): void {
		$this->clefMapper->expects($this->never())->method('find');
		$this->clefMapper->expects($this->never())->method('insert');

		$this->expectException(InvalidArgumentException::class);
		$this->service->resolveClef($input);
	}

	/**
	 * @return array<string, array{array}>
	 */
	public static function invalidResolveInputProvider(): array {
		return [
			'mixed forms' => [['id' => 1, 'sign' => 'G']],
			'non-integer id' => [['id' => '1']],
			'missing sign' => [['line' => 2]],
			'unknown key' => [['sign' => 'G', 'other' => 1]],
			'line is not integer' => [['sign' => 'G', 'line' => '2']],
			'octave is not integer' => [['sign' => 'G', 'line' => 2, 'octave' => '1']],
			'title is not string' => [['sign' => 'G', 'line' => 2, 'title' => 1]],
		];
	}

	public function testUpdateClefChangesAndSerializesFields(): void {
		$clef = Clef::fromParams(['sign' => 'G', 'line' => 2, 'octave' => 0, 'title' => null]);
		$clef->setId(1);
		$this->clefMapper->expects($this->once())->method('findByNotation')
			->with('F', 4, -1, 'Bass')
			->willReturn($clef);
		$this->clefMapper->expects($this->once())->method('update')->with($clef)->willReturnArgument(0);

		$result = $this->service->updateClef($clef, 'F', 4, -1, ' Bass ');

		$this->assertSame([
			'id' => 1,
			'sign' => 'F',
			'line' => 4,
			'octave' => -1,
			'title' => 'Bass',
		], $result);
	}

	public function testUpdateClefLeavesUnspecifiedFieldsUnchanged(): void {
		$clef = Clef::fromParams(['sign' => 'G', 'line' => 2, 'octave' => 0, 'title' => 'Existing']);
		$clef->setId(1);
		$this->clefMapper->expects($this->once())->method('findByNotation')
			->with('G', 2, 0, 'Existing')
			->willReturn($clef);
		$this->clefMapper->expects($this->once())->method('update')->willReturnArgument(0);

		$result = $this->service->updateClef($clef);

		$this->assertSame('Existing', $result['title']);
		$this->assertSame('G', $result['sign']);
	}

	public function testUpdateRejectsDuplicateTuple(): void {
		$clef = Clef::fromParams(['sign' => 'G', 'line' => 2, 'octave' => 0, 'title' => null]);
		$clef->setId(1);
		$duplicate = new Clef();
		$duplicate->setId(2);
		$this->clefMapper->expects($this->once())->method('findByNotation')->with('G', 2, 0, 'Violin')->willReturn($duplicate);
		$this->clefMapper->expects($this->never())->method('update');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('already exists');
		$this->service->updateClef($clef, title: 'Violin');
	}

	public function testDeleteRejectsClefInUse(): void {
		$clef = new Clef();
		$clef->setId(3);
		$this->clefMapper->expects($this->once())->method('find')->with(3)->willReturn($clef);
		$this->clefMapper->expects($this->once())->method('isInUse')->with(3)->willReturn(true);
		$this->clefMapper->expects($this->never())->method('delete');

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Clef is still in use');
		$this->service->deleteClef(3);
	}

	public function testDeleteClefRemovesUnusedClef(): void {
		$clef = new Clef();
		$clef->setId(3);
		$this->clefMapper->expects($this->once())->method('find')->with(3)->willReturn($clef);
		$this->clefMapper->expects($this->once())->method('isInUse')->with(3)->willReturn(false);
		$this->clefMapper->expects($this->once())->method('delete')->with($clef);

		$this->service->deleteClef(3);
	}

}
