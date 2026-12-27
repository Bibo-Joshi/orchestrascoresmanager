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
use OCA\OrchestraScoresManager\Service\PartCompositionService;
use OCA\OrchestraScoresManager\Service\PartService;
use OCA\OrchestraScoresManager\Service\ScoreService;
use OCA\OrchestraScoresManager\Service\SetlistService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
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
	private PartCompositionService $partCompositionService;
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
		$this->partCompositionService = $this->createMock(PartCompositionService::class);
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
			$this->conductorsScoreService,
			$this->partCompositionService,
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

	public function testGetScorePartsWithVariantsReturnsCombinedResults(): void {
		$data = [['part' => ['id' => 3], 'variants' => []]];
		$this->partCompositionService->expects($this->once())->method('getForScore')->with(5)->willReturn($data);

		$response = $this->controller->getScorePartsWithVariants(5);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($data, $response->getData());
	}

	public function testPostScorePartWithVariantsReturnsCreatedComposition(): void {
		$drafts = [['notationPresetId' => 8, 'clef' => null, 'transposition' => null, 'description' => null]];
		$created = ['part' => ['id' => 3], 'variants' => [['id' => 4]]];
		$this->partCompositionService->expects($this->once())->method('createForScore')->with(5, 'Flute', null, $drafts)->willReturn($created);

		$response = $this->controller->postScorePartWithVariants(5, 'Flute', $drafts);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($created, $response->getData());
	}

	public function testPostScorePartWithVariantsRejectsNonIntegerPresetId(): void {
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('The notation preset ID must be an integer');
		$this->controller->postScorePartWithVariants(5, 'Flute', [['notationPresetId' => '8']]);
	}

	public function testPostScorePartWithVariantsRejectsNonArrayVariant(): void {
		$this->partCompositionService->expects($this->never())->method('createForScore');
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('Each part variant must be an object');

		$this->controller->postScorePartWithVariants(5, 'Flute', ['invalid']);
	}

	public function testPostScorePartWithVariantsRejectsNonStringDescription(): void {
		$this->partCompositionService->expects($this->never())->method('createForScore');
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('The variant description must be a string or null');

		$this->controller->postScorePartWithVariants(5, 'Flute', [['description' => 123]]);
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
