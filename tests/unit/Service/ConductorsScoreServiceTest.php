<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\ConductorsScore;
use OCA\OrchestraScoresManager\Db\ConductorsScoreMapper;
use OCA\OrchestraScoresManager\Db\Score;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Policy\ConductorsScorePolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Service\AuthorizationService;
use OCA\OrchestraScoresManager\Service\ConductorsScoreService;
use OCA\OrchestraScoresManager\Service\Exceptions\PermissionDeniedException;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;

final class ConductorsScoreServiceTest extends TestCase {
	private ConductorsScoreMapper $mapper;
	private ScoreMapper $scoreMapper;
	private AuthorizationService $authorization;
	private ConductorsScorePolicy $policy;
	private ConductorsScoreService $service;

	protected function setUp(): void {
		parent::setUp();
		$this->mapper = $this->createMock(ConductorsScoreMapper::class);
		$this->scoreMapper = $this->createMock(ScoreMapper::class);
		$this->authorization = $this->createMock(AuthorizationService::class);
		$this->policy = $this->createMock(ConductorsScorePolicy::class);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $message, array $parameters = []): string => vsprintf($message, $parameters));
		$this->service = new ConductorsScoreService($this->mapper, $this->scoreMapper, $this->authorization, $this->policy, $l10n);
	}

	public function testFindAndGetAuthorizeAndRequireParent(): void {
		$entity = $this->entity(4, 'full');
		$this->authorization->expects($this->exactly(2))->method('authorizePolicy')
			->with($this->policy, PolicyInterface::ACTION_READ);
		$this->mapper->expects($this->exactly(2))->method('find')->with(2)->willReturn($entity);
		$this->scoreMapper->expects($this->exactly(2))->method('find')->with(4)->willReturn(new Score());

		$this->assertSame($entity, $this->service->find(2));
		$this->assertSame($entity->jsonSerialize(), $this->service->get(2));
	}

	public function testFindRejectsMissingEntity(): void {
		$this->mapper->method('find')->willThrowException(new DoesNotExistException('missing'));
		$this->expectExceptionMessage('Conductors score not found');
		$this->service->find(99);
	}

	public function testFindRejectsMissingParent(): void {
		$this->mapper->method('find')->willReturn($this->entity(999, 'full'));
		$this->scoreMapper->method('find')->willThrowException(new DoesNotExistException('missing'));
		$this->expectExceptionMessage('Score not found');
		$this->service->find(2);
	}

	public function testGetForScoreRequiresParentAndSerializesResults(): void {
		$full = $this->entity(5, 'full');
		$condensed = $this->entity(5, 'condensed');
		$this->scoreMapper->expects($this->once())->method('find')->with(5)->willReturn(new Score());
		$this->mapper->expects($this->once())->method('findByScoreId')->with(5)->willReturn([$full, $condensed]);

		$this->assertSame([$full->jsonSerialize(), $condensed->jsonSerialize()], $this->service->getForScore(5));
	}

	public function testGetForScoreRejectsMissingParentAndDeniedAccess(): void {
		$this->scoreMapper->method('find')->willThrowException(new DoesNotExistException('missing'));
		$this->mapper->expects($this->never())->method('findByScoreId');
		try {
			$this->service->getForScore(5);
			$this->fail('Missing parent should be rejected');
		} catch (InvalidArgumentException $e) {
			$this->assertSame('Score not found', $e->getMessage());
		}

		$this->authorization->method('authorizePolicy')->willThrowException(new PermissionDeniedException('Denied'));
		$this->expectException(PermissionDeniedException::class);
		$this->service->getForScore(5);
	}

	public function testCreateNormalizesAndSerializes(): void {
		$this->scoreMapper->expects($this->once())->method('find')->with(5)->willReturn(new Score());
		$this->mapper->expects($this->once())->method('findByScoreIdAndType')->with(5, 'condensed')->willReturn(null);
		$this->mapper->expects($this->once())->method('insert')
			->with($this->callback(static fn (ConductorsScore $entity): bool => $entity->getScoreId() === 5
				&& $entity->getType() === 'condensed' && $entity->getDescription() === 'Reduced score'))
			->willReturnCallback(static function (ConductorsScore $entity): ConductorsScore {
				$entity->setId(8);
				return $entity;
			});

		$this->assertSame([
			'id' => 8,
			'scoreId' => 5,
			'type' => 'condensed',
			'description' => 'Reduced score',
		], $this->service->create(5, ' condensed ', ' Reduced score '));
	}

	public function testCreateNormalizesBlankDescription(): void {
		$this->scoreMapper->method('find')->willReturn(new Score());
		$this->mapper->method('findByScoreIdAndType')->willReturn(null);
		$this->mapper->expects($this->once())->method('insert')
			->with($this->callback(static fn (ConductorsScore $entity): bool => $entity->getDescription() === null))
			->willReturnArgument(0);

		$this->service->create(5, 'full', '  ');
	}

	public function testCreateRejectsDuplicateType(): void {
		$this->scoreMapper->method('find')->willReturn(new Score());
		$this->mapper->method('findByScoreIdAndType')->willReturn($this->entity(5, 'full'));
		$this->mapper->expects($this->never())->method('insert');

		$this->expectExceptionMessage('A conductor\'s score of type "full" already exists for this score');
		$this->service->create(5, 'full');
	}

	public function testCreateRejectsUnsupportedTypeAndMissingParent(): void {
		$this->scoreMapper->method('find')->willReturn(new Score());
		try {
			$this->service->create(5, ' unknown ');
			$this->fail('Unsupported type should be rejected');
		} catch (InvalidArgumentException $e) {
			$this->assertSame('Unsupported conductor\'s score variant type "unknown"', $e->getMessage());
		}

		$this->scoreMapper->method('find')->willThrowException(new DoesNotExistException('missing'));
		$this->expectExceptionMessage('Score not found');
		$this->service->create(99, 'full');
	}

	public function testCreateAuthorizesBeforeLookup(): void {
		$this->authorization->method('authorizePolicy')->willThrowException(new PermissionDeniedException('Denied'));
		$this->scoreMapper->expects($this->never())->method('find');
		$this->mapper->expects($this->never())->method('findByScoreIdAndType');

		$this->expectException(PermissionDeniedException::class);
		$this->service->create(5, 'full');
	}

	public function testUpdateChangesOnlyDescriptionAndClearsBlank(): void {
		$entity = $this->entity(4, 'full', 'Old');
		$this->scoreMapper->method('find')->willReturn(new Score());
		$this->mapper->expects($this->never())->method('findByScoreIdAndType');
		$this->mapper->expects($this->exactly(2))->method('update')->willReturnArgument(0);

		$result = $this->service->update($entity, description: ' New ');
		$this->assertSame('New', $result['description']);
		$result = $this->service->update($entity, type: ' full ', description: '  ');
		$this->assertNull($result['description']);
		$this->assertSame(4, $result['scoreId']);
		$this->assertSame('full', $result['type']);
	}

	public function testUpdateChangesTypeWhenAvailable(): void {
		$entity = $this->entity(4, 'full');
		$this->scoreMapper->method('find')->willReturn(new Score());
		$this->mapper->expects($this->once())->method('findByScoreIdAndType')->with(4, 'condensed')->willReturn(null);
		$this->mapper->expects($this->once())->method('update')->willReturnArgument(0);
		$result = $this->service->update($entity, type: ' condensed ');
		$this->assertSame('condensed', $result['type']);
		$this->assertSame(4, $result['scoreId']);
	}

	public function testUpdateRejectsDuplicateTypeWithoutChangingEntity(): void {
		$entity = $this->entity(4, 'full', 'Old');
		$this->scoreMapper->method('find')->willReturn(new Score());
		$this->mapper->expects($this->once())->method('findByScoreIdAndType')->with(4, 'condensed')->willReturn($this->entity(4, 'condensed'));
		$this->mapper->expects($this->never())->method('update');
		try {
			$this->service->update($entity, type: 'condensed', description: 'New');
			$this->fail('Duplicate variant should be rejected');
		} catch (InvalidArgumentException $e) {
			$this->assertSame('A conductor\'s score of type "condensed" already exists for this score', $e->getMessage());
			$this->assertSame('full', $entity->getType());
			$this->assertSame('Old', $entity->getDescription());
		}
	}

	public function testUpdateRejectsUnsupportedType(): void {
		$entity = $this->entity(4, 'full');
		$this->scoreMapper->method('find')->willReturn(new Score());
		$this->mapper->expects($this->never())->method('update');
		$this->expectExceptionMessage('Unsupported conductor\'s score variant type "other"');
		$this->service->update($entity, type: 'other');
	}

	public function testUpdateRequiresAuthorizationAndParent(): void {
		$entity = $this->entity(4, 'full');
		$this->authorization->method('authorizePolicy')->willThrowException(new PermissionDeniedException('Denied'));
		$this->scoreMapper->expects($this->never())->method('find');
		$this->mapper->expects($this->never())->method('update');

		$this->expectException(PermissionDeniedException::class);
		$this->service->update($entity, description: 'Changed');
	}

	public function testUpdateRejectsMissingParent(): void {
		$entity = $this->entity(4, 'full');
		$this->scoreMapper->method('find')->willThrowException(new DoesNotExistException('missing'));
		$this->mapper->expects($this->never())->method('update');

		$this->expectExceptionMessage('Score not found');
		$this->service->update($entity, description: 'Changed');
	}

	public function testDeleteRemovesEntityAndChecksAuthorization(): void {
		$entity = $this->entity(4, 'full');
		$this->mapper->expects($this->once())->method('find')->with(2)->willReturn($entity);
		$this->scoreMapper->expects($this->once())->method('find')->with(4)->willReturn(new Score());
		$this->mapper->expects($this->once())->method('delete')->with($entity);
		$this->service->delete(2);
	}

	public function testDeleteAuthorizationPrecedesLookup(): void {
		$this->authorization->method('authorizePolicy')->willThrowException(new PermissionDeniedException('Denied'));
		$this->mapper->expects($this->never())->method('find');

		$this->expectException(PermissionDeniedException::class);
		$this->service->delete(2);
	}

	private function entity(int $scoreId, string $type, ?string $description = null): ConductorsScore {
		$entity = ConductorsScore::fromParams(['scoreId' => $scoreId, 'type' => $type, 'description' => $description]);
		$entity->setId(2);
		return $entity;
	}
}
