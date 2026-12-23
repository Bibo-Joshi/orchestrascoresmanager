<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\unit\Controller;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Controller\ScoreApiController;
use OCA\OrchestraScoresManager\Db\Comment;
use OCA\OrchestraScoresManager\Db\Score;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Db\ScoreTagLinkMapper;
use OCA\OrchestraScoresManager\Db\TagMapper;
use OCA\OrchestraScoresManager\Service\CommentService;
use OCA\OrchestraScoresManager\Service\ConductorsScoreService;
use OCA\OrchestraScoresManager\Service\Exceptions\PermissionDeniedException;
use OCA\OrchestraScoresManager\Service\FolderCollectionService;
use OCA\OrchestraScoresManager\Service\PartService;
use OCA\OrchestraScoresManager\Service\ScoreMetadataValidator;
use OCA\OrchestraScoresManager\Service\ScoreService;
use OCA\OrchestraScoresManager\Service\SetlistService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IL10N;
use OCP\IRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for ScoreApiController.
 */
final class ScoreApiControllerTest extends TestCase {
	private ScoreMapper $scoreMapper;
	private ScoreTagLinkMapper $linkMapper;
	private TagMapper $tagMapper;
	private ScoreService $scoreService;
	private CommentService $commentService;
	private FolderCollectionService $folderCollectionService;
	private SetlistService $setlistService;
	private PartService $partService;
	private ConductorsScoreService $conductorsScoreService;
	private IRequest $request;
	private ScoreApiController $controller;

	protected function setUp(): void {
		parent::setUp();

		$this->scoreMapper = $this->createMock(ScoreMapper::class);
		$this->linkMapper = $this->createMock(ScoreTagLinkMapper::class);
		$this->tagMapper = $this->createMock(TagMapper::class);
		$this->scoreService = $this->createMock(ScoreService::class);
		$this->commentService = $this->createMock(CommentService::class);
		$this->folderCollectionService = $this->createMock(FolderCollectionService::class);
		$this->setlistService = $this->createMock(SetlistService::class);
		$this->partService = $this->createMock(PartService::class);
		$this->conductorsScoreService = $this->createMock(ConductorsScoreService::class);
		$this->request = $this->createMock(IRequest::class);

		$this->controller = new ScoreApiController(
			'orchestrascoresmanager',
			$this->request,
			$this->scoreMapper,
			$this->linkMapper,
			$this->tagMapper,
			$this->scoreService,
			$this->commentService,
			$this->folderCollectionService,
			$this->setlistService,
			$this->partService,
			$this->conductorsScoreService
		);
	}

	public function testGetScoreConductorsScoresReturnsList(): void {
		$data = [['id' => 1, 'scoreId' => 5, 'type' => 'full', 'description' => null]];
		$this->conductorsScoreService->expects($this->once())->method('getForScore')->with(5)->willReturn($data);
		$response = $this->controller->getScoreConductorsScores(5);
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($data, $response->getData());
	}

	public function testPostScoreConductorsScoreReturnsCreated(): void {
		$data = ['id' => 1, 'scoreId' => 5, 'type' => 'condensed', 'description' => 'Reduced'];
		$this->conductorsScoreService->expects($this->once())->method('create')->with(5, 'condensed', 'Reduced')->willReturn($data);
		$response = $this->controller->postScoreConductorsScore(5, 'condensed', 'Reduced');
		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($data, $response->getData());
	}

	public function testGetScoreConductorsScoresMapsInvalidInputToBadRequest(): void {
		$this->conductorsScoreService->method('getForScore')->willThrowException(new InvalidArgumentException('Score not found'));
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('Score not found');
		$this->controller->getScoreConductorsScores(55);
	}

	public function testGetScoresReturnsAllScores(): void {
		$expectedScores = [
			['id' => 1, 'title' => 'Symphony No. 1'],
			['id' => 2, 'title' => 'Symphony No. 2'],
		];

		$this->scoreService->expects($this->once())
			->method('getAllScores')
			->willReturn($expectedScores);

		$response = $this->controller->getScores();

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals($expectedScores, $response->getData());
		$this->assertEquals(Http::STATUS_OK, $response->getStatus());
	}

	public function testPostPartReturnsCreatedObject(): void {
		$part = ['id' => 3, 'scoreId' => 4, 'title' => 'Flute', 'description' => null];
		$this->partService->expects($this->once())->method('createPart')->with(4, 'Flute', null)->willReturn($part);

		$response = $this->controller->postPart(4, 'Flute');

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($part, $response->getData());
	}

	public function testGetScorePartsReturnsParts(): void {
		$parts = [['id' => 3, 'scoreId' => 4, 'title' => 'Flute', 'description' => null]];
		$this->partService->expects($this->once())->method('getPartsForScore')->with(4)->willReturn($parts);

		$response = $this->controller->getScoreParts(4);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($parts, $response->getData());
	}

	public function testGetScoresWithIdsReturnsSpecificScores(): void {
		$expectedScores = [
			['id' => 1, 'title' => 'Symphony No. 1'],
			['id' => 3, 'title' => 'Symphony No. 3'],
		];

		$this->scoreService->expects($this->once())
			->method('getScoresByIds')
			->with([1, 3])
			->willReturn($expectedScores);

		$response = $this->controller->getScores([1, 3]);

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals($expectedScores, $response->getData());
		$this->assertEquals(Http::STATUS_OK, $response->getStatus());
	}

	public function testGetScoresThrowsOCSForbiddenWhenNotAuthorized(): void {
		$this->scoreService->expects($this->once())
			->method('getAllScores')
			->willThrowException(new PermissionDeniedException('Not authorized'));

		$this->expectException(OCSForbiddenException::class);
		$this->expectExceptionMessage('Not authorized');

		$this->controller->getScores();
	}

	private function enableMetadataValidation(): void {
		$l = $this->createStub(IL10N::class);
		$l->method('t')->willReturnCallback(
			static fn (string $message, array $parameters = []): string => vsprintf($message, $parameters)
		);

		$this->scoreService->method('validateMetadata')
			->willReturnCallback(static function (array $params) use ($l): array {
				$metadata = [];
				if (array_key_exists('bpm', $params)) {
					$metadata['bpm'] = ScoreMetadataValidator::validateBpm($params['bpm'], $l);
				}
				if (array_key_exists('key', $params)) {
					$metadata['key'] = ScoreMetadataValidator::validateKey($params['key'], $l);
				}
				return $metadata;
			});
	}

	#[TestWith([[], null, null])]
	#[TestWith([['bpm' => null, 'key' => null], null, null])]
	#[TestWith([['bpm' => 40], 40, null])]
	#[TestWith([['key' => ['fifth' => 8, 'mode' => 'minor']], null, ['fifth' => 8, 'mode' => 'minor']])]
	#[TestWith([['bpm' => 132, 'key' => ['fifth' => 6, 'mode' => 'major']], 132, ['fifth' => 6, 'mode' => 'major']])]
	public function testPostScorePassesValidatedMetadata(array $params, ?int $bpm, ?array $key): void {
		$this->enableMetadataValidation();
		$this->request->method('getParams')->willReturn($params);

		$this->scoreService->expects($this->once())
			->method('createScore')
			->willReturnCallback(function (Score $score) use ($bpm, $key): Score {
				$this->assertSame('Test Score', $score->getTitle());
				$this->assertSame($bpm, $score->getBpm());
				$this->assertSame($key, $score->jsonSerialize()['key']);
				$score->setId(1);
				return $score;
			});

		$response = $this->controller->postScore(title: 'Test Score');
		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($bpm, $response->getData()->getBpm());
		$this->assertSame($key, $response->getData()->jsonSerialize()['key']);
	}

	#[TestWith(['132', 132])]
	#[TestWith([132.5, 132])]
	#[TestWith([280.9, 280])]
	#[TestWith([true, 1])]
	#[TestWith([39, 39])]
	#[TestWith([281, 281])]
	public function testPostScoreRejectsInvalidRawBpm(mixed $raw, int $converted): void {
		$this->enableMetadataValidation();
		$this->request->method('getParams')->willReturn(['bpm' => $raw]);

		$this->scoreService->expects($this->never())->method('createScore');

		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('BPM must be an integer between 40 and 280');

		$this->controller->postScore(title: 'Test Score', bpm: $converted);
	}

	public function testPostScoreRejectsInvalidKey(): void {
		$this->enableMetadataValidation();
		$this->request->method('getParams')->willReturn([
			'bpm' => 132,
			'key' => ['fifth' => 9, 'mode' => 'major'],
		]);

		$this->scoreService->expects($this->never())->method('createScore');
		$this->expectException(OCSBadRequestException::class);

		$this->controller->postScore(title: 'Test Score');
	}

	#[TestWith([[], 132, ['fifth' => 6, 'mode' => 'major']])]
	#[TestWith([['bpm' => 280], 280, ['fifth' => 6, 'mode' => 'major']])]
	#[TestWith([['key' => ['fifth' => -6, 'mode' => 'major']], 132, ['fifth' => -6, 'mode' => 'major']])]
	#[TestWith([['bpm' => 96, 'key' => ['fifth' => 8, 'mode' => 'minor']], 96, ['fifth' => 8, 'mode' => 'minor']])]
	#[TestWith([['bpm' => null], null, ['fifth' => 6, 'mode' => 'major']])]
	#[TestWith([['key' => null], 132, null])]
	#[TestWith([['bpm' => null, 'key' => null], null, null])]
	public function testPatchScorePassesValidatedMetadata(array $params, ?int $bpm, ?array $key): void {
		$this->enableMetadataValidation();

		$score = new Score();
		$score->setId(1);
		$score->setTitle('Original Title');
		$score->setBpm(132);
		$score->setKey(['fifth' => 6, 'mode' => 'major']);

		$this->scoreService->method('getScoreById')->with(1)->willReturn($score);
		$this->request->method('getParams')->willReturn(['id' => 1] + $params);

		$this->scoreService->expects($this->once())
			->method('updateScore')
			->willReturnCallback(function (Score $updated) use ($bpm, $key): Score {
				$this->assertSame('Original Title', $updated->getTitle());
				$this->assertSame($bpm, $updated->getBpm());
				$this->assertSame($key, $updated->jsonSerialize()['key']);
				return $updated;
			});

		$response = $this->controller->patchScore(id: 1);
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($bpm, $response->getData()->getBpm());
		$this->assertSame($key, $response->getData()->jsonSerialize()['key']);
	}

	#[TestWith([['bpm' => '132']])]
	#[TestWith([['bpm' => 281]])]
	#[TestWith([['key' => ['fifth' => 9, 'mode' => 'major']]])]
	#[TestWith([['bpm' => 96, 'key' => ['fifth' => 2, 'mode' => 'dorian']]])]
	#[TestWith([['bpm' => 0, 'key' => ['fifth' => 2, 'mode' => 'minor']]])]
	public function testPatchScoreRejectsInvalidMetadataWithoutPartialChanges(array $params): void {
		$this->enableMetadataValidation();

		$score = new Score();
		$score->setId(1);
		$score->setTitle('Original Title');
		$score->setBpm(132);
		$score->setKey(['fifth' => 6, 'mode' => 'major']);
		$before = $score->jsonSerialize();

		$this->scoreService->method('getScoreById')->willReturn($score);
		$this->request->method('getParams')->willReturn([
			'id' => 1,
			'title' => 'Changed Title',
			'tagIds' => [3, 5],
			'scoreBook' => ['id' => 2, 'index' => 4],
		] + $params);

		$this->scoreService->expects($this->never())->method('updateScore');

		try {
			$this->controller->patchScore(id: 1);
			$this->fail('Invalid metadata must be rejected');
		} catch (OCSBadRequestException) {
			$this->assertSame($before, $score->jsonSerialize());
		}
	}

	#[TestWith(['musicalKey'])]
	#[TestWith(['musical_key'])]
	#[TestWith(['MUSICALKEY'])]
	#[TestWith(['BPM'])]
	#[TestWith(['Key'])]
	public function testPatchScoreMapsInvalidMetadataFieldToBadRequest(string $field): void {
		$score = new Score();
		$score->setId(1);

		$params = ['id' => 1, $field => null];
		$this->request->method('getParams')->willReturn($params);
		$this->scoreService->method('getScoreById')->willReturn($score);

		$this->scoreService->expects($this->once())
			->method('validateMetadata')
			->with($params)
			->willThrowException(new InvalidArgumentException('Invalid score metadata field "' . $field . '"'));

		$this->scoreService->expects($this->never())->method('updateScore');

		$this->expectException(OCSBadRequestException::class);
		$this->controller->patchScore(id: 1);
	}

	public function testGetScoresIncludesMetadata(): void {
		$score = new Score();
		$score->setId(1);
		$score->setTitle('Test Score');
		$score->setBpm(132);
		$score->setKey(['fifth' => 8, 'mode' => 'minor']);

		$this->scoreService->method('getAllScores')->willReturn([$score]);

		$response = $this->controller->getScores();
		$data = $response->getData()[0]->jsonSerialize();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(132, $data['bpm']);
		$this->assertSame(['fifth' => 8, 'mode' => 'minor'], $data['key']);
		$this->assertArrayNotHasKey('musicalKey', $data);
		$this->assertArrayNotHasKey('musical_key', $data);
	}

	public function testPostScoreWithMetadataPreservesAuthorization(): void {
		$this->enableMetadataValidation();
		$this->request->method('getParams')->willReturn(['bpm' => 132]);

		$this->scoreService->expects($this->once())
			->method('createScore')
			->willThrowException(new PermissionDeniedException('Cannot create score'));

		$this->expectException(OCSForbiddenException::class);
		$this->controller->postScore(title: 'Test Score');
	}

	public function testPatchScoreWithMetadataPreservesAuthorization(): void {
		$this->enableMetadataValidation();

		$score = new Score();
		$score->setId(1);
		$this->request->method('getParams')->willReturn(['id' => 1, 'bpm' => 132]);
		$this->scoreService->method('getScoreById')->willReturn($score);

		$this->scoreService->expects($this->once())
			->method('updateScore')
			->willThrowException(new PermissionDeniedException('Cannot update score'));

		$this->expectException(OCSForbiddenException::class);
		$this->controller->patchScore(id: 1);
	}

	public function testPostScoreCreatesNewScore(): void {
		$score = new Score();
		$score->setId(1);
		$score->setTitle('New Score');

		$this->scoreService->expects($this->once())
			->method('createScore')
			->willReturn($score);

		$response = $this->controller->postScore(
			title: 'New Score',
			composer: 'Mozart'
		);

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals($score, $response->getData());
		$this->assertEquals(Http::STATUS_CREATED, $response->getStatus());
	}

	public function testPostScoreWithTagIdsAndScoreBook(): void {
		$score = new Score();
		$score->setId(1);
		$score->setTitle('New Score');

		$tagIds = [1, 2, 3];
		$scoreBook = ['id' => 5, 'index' => 10];

		$this->scoreService->expects($this->once())
			->method('createScore')
			->with(
				$this->isInstanceOf(Score::class),
				$tagIds,
				['scoreBookId' => 5, 'index' => 10]
			)
			->willReturn($score);

		$response = $this->controller->postScore(
			title: 'New Score',
			tagIds: $tagIds,
			scoreBook: $scoreBook
		);

		$this->assertEquals($score, $response->getData());
		$this->assertEquals(Http::STATUS_CREATED, $response->getStatus());
	}

	#[TestWith([PermissionDeniedException::class, OCSForbiddenException::class, 'Cannot create score'])]
	#[TestWith([\InvalidArgumentException::class, OCSBadRequestException::class, 'Title cannot be empty'])]
	public function testPostScoreThrowsExceptions(string $serviceException, string $expectedOCSException, string $message): void {
		$this->scoreService->expects($this->once())
			->method('createScore')
			->willThrowException(new $serviceException($message));

		$this->expectException($expectedOCSException);
		$this->expectExceptionMessage($message);

		$this->controller->postScore(title: 'Test');
	}

	public function testPatchScoreUpdatesExistingScore(): void {
		$score = new Score();
		$score->setId(1);
		$score->setTitle('Original Title');
		$score->setComposer('Mozart');
		$score->setYear(1791);

		$updatedScore = new Score();
		$updatedScore->setId(1);
		$updatedScore->setTitle('Updated Title');
		$updatedScore->setComposer('Mozart');
		$updatedScore->setYear(1791);

		$this->scoreService->expects($this->once())
			->method('getScoreById')
			->with(1)
			->willReturn($score);

		$this->request->expects($this->once())
			->method('getParams')
			->willReturn(['id' => 1, 'title' => 'Updated Title']);

		$this->scoreService->expects($this->once())
			->method('updateScore')
			->willReturn($updatedScore);

		$response = $this->controller->patchScore(id: 1, title: 'Updated Title');

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals($updatedScore, $response->getData());
		$this->assertEquals(Http::STATUS_OK, $response->getStatus());
		// Verify that unchanged fields are present in response
		$this->assertEquals('Mozart', $response->getData()->getComposer());
		$this->assertEquals(1791, $response->getData()->getYear());
	}

	#[TestWith([PermissionDeniedException::class, OCSForbiddenException::class, 'Cannot update score'])]
	#[TestWith([\InvalidArgumentException::class, OCSBadRequestException::class, 'Score not found'])]
	public function testPatchScoreThrowsExceptions(string $serviceException, string $expectedOCSException, string $message): void {
		$this->scoreService->expects($this->once())
			->method('getScoreById')
			->with(1)
			->willThrowException(new $serviceException($message));

		$this->expectException($expectedOCSException);
		$this->expectExceptionMessage($message);

		$this->controller->patchScore(id: 1, title: 'New Title');
	}

	public function testDeleteScoreRemovesScore(): void {
		$this->scoreService->expects($this->once())
			->method('deleteScoreById')
			->with(1);

		$response = $this->controller->deleteScore(1);

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertNull($response->getData());
		$this->assertEquals(Http::STATUS_NO_CONTENT, $response->getStatus());
	}

	public function testDeleteScoreThrowsOCSForbiddenWhenNotAuthorized(): void {
		$this->scoreService->expects($this->once())
			->method('deleteScoreById')
			->with(1)
			->willThrowException(new PermissionDeniedException('Cannot delete score'));

		$this->expectException(OCSForbiddenException::class);
		$this->expectExceptionMessage('Cannot delete score');

		$this->controller->deleteScore(1);
	}

	public function testGetScoreCommentsReturnsComments(): void {
		$expectedComments = [
			['id' => 1, 'content' => 'Great piece!', 'scoreId' => 1],
			['id' => 2, 'content' => 'Needs work', 'scoreId' => 1],
		];

		$this->commentService->expects($this->once())
			->method('getCommentsForScore')
			->with(1)
			->willReturn($expectedComments);

		$response = $this->controller->getScoreComments(1);

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals($expectedComments, $response->getData());
		$this->assertEquals(Http::STATUS_OK, $response->getStatus());
	}

	public function testGetScoreCommentsThrowsOCSForbiddenWhenNotAuthorized(): void {
		$this->commentService->expects($this->once())
			->method('getCommentsForScore')
			->with(1)
			->willThrowException(new PermissionDeniedException('Cannot view comments'));

		$this->expectException(OCSForbiddenException::class);
		$this->expectExceptionMessage('Cannot view comments');

		$this->controller->getScoreComments(1);
	}

	public function testPostScoreCommentCreatesComment(): void {
		$comment = new Comment();
		$comment->setId(1);
		$comment->setContent('New comment');
		$comment->setUserId('user1');
		$comment->setScoreId(1);

		$this->commentService->expects($this->once())
			->method('createComment')
			->with($this->isInstanceOf(Comment::class))
			->willReturn($comment);

		$response = $this->controller->postScoreComment(
			id: 1,
			content: 'New comment',
			userId: 'user1',
			creationDate: 1234567890
		);

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals($comment, $response->getData());
		$this->assertEquals(Http::STATUS_CREATED, $response->getStatus());
	}

	public function testPostScoreCommentThrowsOCSForbiddenWhenNotAuthorized(): void {
		$this->commentService->expects($this->once())
			->method('createComment')
			->willThrowException(new PermissionDeniedException('Cannot create comment'));

		$this->expectException(OCSForbiddenException::class);
		$this->expectExceptionMessage('Cannot create comment');

		$this->controller->postScoreComment(
			id: 1,
			content: 'Test',
			userId: 'user1',
			creationDate: 1234567890
		);
	}

	public function testGetScoreFolderCollectionsReturnsFolderCollections(): void {
		$expectedCollections = [
			['id' => 1, 'title' => 'Concert Program 1'],
			['id' => 2, 'title' => 'Concert Program 2'],
		];

		$this->folderCollectionService->expects($this->once())
			->method('getFolderCollectionsForScore')
			->with(1)
			->willReturn($expectedCollections);

		$response = $this->controller->getScoreFolderCollections(1);

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals($expectedCollections, $response->getData());
		$this->assertEquals(Http::STATUS_OK, $response->getStatus());
	}

	public function testGetScoreFolderCollectionsThrowsOCSForbiddenWhenNotAuthorized(): void {
		$this->folderCollectionService->expects($this->once())
			->method('getFolderCollectionsForScore')
			->with(1)
			->willThrowException(new PermissionDeniedException('Cannot view folder collections'));

		$this->expectException(OCSForbiddenException::class);
		$this->expectExceptionMessage('Cannot view folder collections');

		$this->controller->getScoreFolderCollections(1);
	}

	public function testGetScoreSetlistsReturnsPage(): void {
		$page = [
			'setlists' => [['id' => 1, 'title' => 'Concert']],
			'pagination' => ['nextCursor' => null, 'total' => 1],
		];

		$this->setlistService->expects($this->once())
			->method('getSetlistsForScore')
			->with(5, 10, 'abc', 'name', 'ASC')
			->willReturn($page);

		$response = $this->controller->getScoreSetlists(5, 10, 'abc', 'name', 'ASC');

		$this->assertInstanceOf(DataResponse::class, $response);
		$this->assertEquals($page, $response->getData());
		$this->assertEquals(Http::STATUS_OK, $response->getStatus());
	}

	public function testGetScoreSetlistsThrowsOCSBadRequestOnInvalidArguments(): void {
		$this->setlistService->expects($this->once())
			->method('getSetlistsForScore')
			->willThrowException(new \InvalidArgumentException('Invalid cursor.'));

		$this->expectException(OCSBadRequestException::class);

		$this->controller->getScoreSetlists(5, null, 'broken');
	}
}
