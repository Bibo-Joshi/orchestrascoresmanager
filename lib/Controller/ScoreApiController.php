<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Controller;

use OCA\OrchestraScoresManager\Db\Comment;
use OCA\OrchestraScoresManager\Db\Score;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Db\ScoreTagLinkMapper;
use OCA\OrchestraScoresManager\Db\TagMapper;
use OCA\OrchestraScoresManager\ResponseDefinitions;
use OCA\OrchestraScoresManager\Service\CommentService;
use OCA\OrchestraScoresManager\Service\ConductorsScoreService;
use OCA\OrchestraScoresManager\Service\FolderCollectionService;
use OCA\OrchestraScoresManager\Service\PartCompositionService;
use OCA\OrchestraScoresManager\Service\PartService;
use OCA\OrchestraScoresManager\Service\ScoreService;
use OCA\OrchestraScoresManager\Service\SetlistService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\AppFramework\OCSController;
use OCP\DB\Exception;
use OCP\IRequest;

/**
 * @psalm-import-type OrchestraScoresManagerScore from ResponseDefinitions
 * @psalm-import-type OrchestraScoresManagerComment from ResponseDefinitions
 * @psalm-import-type OrchestraScoresManagerFolderCollection from ResponseDefinitions
 * @psalm-import-type OrchestraScoresManagerFolderCollectionScore from ResponseDefinitions
 * @psalm-import-type OrchestraScoresManagerSetlistPage from ResponseDefinitions
 * @psalm-import-type OrchestraScoresManagerPart from ResponseDefinitions
 * @psalm-import-type OrchestraScoresManagerPartWithVariants from ResponseDefinitions
 * @psalm-import-type OrchestraScoresManagerPartComposition from ResponseDefinitions
 * @psalm-import-type OrchestraScoresManagerConductorsScore from ResponseDefinitions
 * @psalm-suppress UnusedClass - Controller discovered by NextCloud framework
 */
#[OpenAPI(scope: OpenAPI::SCOPE_DEFAULT)]
class ScoreApiController extends OCSController {
	use ServiceExceptionBridgeTrait;

	public function __construct(
		string $appName,
		IRequest $request,
		private readonly ScoreMapper $scoreMapper,
		private readonly ScoreTagLinkMapper $linkMapper,
		private readonly TagMapper $tagMapper,
		private readonly ScoreService $scoreService,
		private readonly CommentService $commentService,
		private readonly FolderCollectionService $folderCollectionService,
		private readonly SetlistService $setlistService,
		private readonly PartService $partService,
		private readonly ConductorsScoreService $conductorsScoreService,
		private readonly PartCompositionService $partCompositionService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Get all parts and their variants for a score.
	 *
	 * @param int $id Score ID
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerPartWithVariants>, array{}> Parts and variants
	 *
	 * 200: Successful response with the parts and variants
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/scores/{id}/parts-with-variants')]
	public function getScorePartsWithVariants(int $id): DataResponse {
		return new DataResponse($this->callService(fn () => $this->partCompositionService->getForScore($id)));
	}

	/**
	 * Create a part and its variants atomically.
	 *
	 * @param int $id Score ID
	 * @param string $title Part title
	 * @param list<array{notationPresetId?: int|null, clef?: array{sign: string, line?: int|null, octave?: int}|null, transposition?: array{diatonic: int, chromatic: int, octave: int}|null, description?: string|null}> $variants Variant drafts
	 * @param string|null $description Part description
	 * @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerPartComposition, array{}> Created part and variants
	 *
	 * 201: Successful response with the created part and variants
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/scores/{id}/parts-with-variants')]
	public function postScorePartWithVariants(int $id, string $title, array $variants = [], ?string $description = null): DataResponse {
		$validatedVariants = $this->validateVariantDrafts($variants);
		$created = $this->callService(fn () => $this->partCompositionService->createForScore($id, $title, $description, $validatedVariants));
		return new DataResponse($created, Http::STATUS_CREATED);
	}

	/**
	 * Validate notation fields for every variant draft.
	 *
	 * @param list<array{notationPresetId?: int|null, clef?: array{sign: string, line?: int|null, octave?: int}|null, transposition?: array{diatonic: int, chromatic: int, octave: int}|null, description?: string|null}> $variants Variant drafts
	 * @return list<array{notationPresetId?: int|null, clef?: array|null, transposition?: array|null, description?: string|null}> Validated drafts
	 * @throws OCSBadRequestException If a draft field has an invalid type
	 */
	private function validateVariantDrafts(array $variants): array {
		$validated = [];
		foreach ($variants as $variant) {
			if (!is_array($variant)) {
				throw new OCSBadRequestException('Each part variant must be an object');
			}
			$notationPresetId = $variant['notationPresetId'] ?? null;
			$clef = $variant['clef'] ?? null;
			$transposition = $variant['transposition'] ?? null;
			$description = $variant['description'] ?? null;
			$this->validateNotationTypes($notationPresetId, $clef, $transposition);
			if ($description !== null && !is_string($description)) {
				throw new OCSBadRequestException('The variant description must be a string or null');
			}
			$validated[] = [
				'notationPresetId' => $notationPresetId,
				'clef' => $clef,
				'transposition' => $transposition,
				'description' => $description,
			];
		}
		return $validated;
	}

	/**
	 * Validate raw notation value types.
	 *
	 * @throws OCSBadRequestException If a notation field has an invalid type
	 */
	private function validateNotationTypes(mixed $notationPresetId, mixed $clef, mixed $transposition): void {
		if ($notationPresetId !== null && !is_int($notationPresetId)) {
			throw new OCSBadRequestException('The notation preset ID must be an integer');
		}
		if ($clef !== null && !is_array($clef)) {
			throw new OCSBadRequestException('The clef must be an object');
		}
		if ($transposition !== null && !is_array($transposition)) {
			throw new OCSBadRequestException('The transposition must be an object');
		}
		if (is_array($clef)) {
			foreach (['id', 'octave'] as $key) {
				if (array_key_exists($key, $clef) && !is_int($clef[$key])) {
					throw new OCSBadRequestException('The clef value must be an integer');
				}
			}
			if (array_key_exists('line', $clef) && $clef['line'] !== null && !is_int($clef['line'])) {
				throw new OCSBadRequestException('The clef line must be an integer or null');
			}
			foreach (['sign', 'title'] as $key) {
				if (array_key_exists($key, $clef) && $clef[$key] !== null && !is_string($clef[$key])) {
					throw new OCSBadRequestException('The clef value must be a string or null');
				}
			}
		}
		if (is_array($transposition)) {
			foreach (['diatonic', 'chromatic', 'octave'] as $key) {
				if (array_key_exists($key, $transposition) && !is_int($transposition[$key])) {
					throw new OCSBadRequestException('Transposition values must be integers');
				}
			}
		}
	}

	/**
	 * Return all available scores or a list of specific scores by IDs
	 *
	 * @param list<int>|null $ids Optional list of score IDs to fetch
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerScore>, array{}> the list of scores
	 *
	 * 200: Successful response with the list of scores
	 * @throws OCSBadRequestException Invalid request parameters
	 * @throws OCSForbiddenException Insufficient permissions
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/scores')]
	public function getScores(?array $ids = null): DataResponse {
		if ($ids !== null) {
			$scores = $this->callService(fn () => $this->scoreService->getScoresByIds($ids));
		} else {
			$scores = $this->callService(fn () => $this->scoreService->getAllScores());
		}
		return new DataResponse($scores);
	}

	/**
	 * Add a new score
	 *
	 * @param string $title The title of the score
	 * @param list<string>|null $titlesShort The short titles of the score
	 * @param string|null $composer The composer of the score
	 * @param string|null $arranger The arranger of the score
	 * @param string|null $publisher The publisher of the score
	 * @param int|null $year The year of publication
	 * @param float|null $difficulty The difficulty level of the score
	 * @param list<string>|null $medleyContents The contents of the medley
	 * @param string|null $defects Any defects of the score
	 * @param string|null $physicalCopiesStatus The status of physical copies
	 * @param string|null $digitalStatus The digital status of the score
	 * @param list<string>|null $gemaIds The GEMA IDs of the score
	 * @param int|null $duration The duration of the score in seconds
	 * @param list<int>|null $tagIds optional list of tag ids to link
	 * @param array{id: int, index: int}|null $scoreBook Score book info with id and index (both required)
	 *
	 * @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerScore, array{}> the created score
	 *
	 * 201: Successful creation of the score
	 *
	 * @throws Exception if DB insertion fails
	 * @throws \Throwable
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/scores')]
	public function postScore(
		string $title,
		?array $titlesShort = null,
		?string $composer = null,
		?string $arranger = null,
		?string $publisher = null,
		?int $year = null,
		?float $difficulty = null,
		?array $medleyContents = null,
		?string $defects = null,
		?string $physicalCopiesStatus = null,
		?string $digitalStatus = null,
		?array $gemaIds = null,
		?int $duration = null,
		?array $tagIds = null,
		?array $scoreBook = null,
	): DataResponse {
		$score = Score::fromParams([
			'title' => $title,
			'titlesShort' => $titlesShort,
			'composer' => $composer,
			'arranger' => $arranger,
			'publisher' => $publisher,
			'year' => $year,
			'difficulty' => $difficulty,
			'medleyContents' => $medleyContents,
			'defects' => $defects,
			'physicalCopiesStatus' => $physicalCopiesStatus,
			'digitalStatus' => $digitalStatus,
			'gemaIds' => $gemaIds,
			'duration' => $duration,
		]);

		// Build score book info if provided
		$scoreBookInfo = null;
		if ($scoreBook !== null) {
			$scoreBookInfo = [
				'scoreBookId' => $scoreBook['id'] ?? null,
				'index' => $scoreBook['index'] ?? null,
			];
		}

		$created = $this->callService(fn () => $this->scoreService->createScore($score, $tagIds, $scoreBookInfo));

		return new DataResponse($created, Http::STATUS_CREATED);
	}

	/**
	 * Update an existing score
	 *
	 * @param int $id The ID of the score to update
	 * @param string|null $title The title of the score
	 * @param list<string>|null $titlesShort The short titles of the score
	 * @param string|null $composer The composer of the score
	 * @param string|null $arranger The arranger of the score
	 * @param string|null $publisher The publisher of the score
	 * @param int|null $year The year of publication
	 * @param float|null $difficulty The difficulty level of the score
	 * @param list<string>|null $medleyContents The contents of the medley
	 * @param string|null $defects Any defects of the score
	 * @param string|null $physicalCopiesStatus The status of physical copies
	 * @param string|null $digitalStatus The digital status of the score
	 * @param list<string>|null $gemaIds The GEMA IDs of the score
	 * @param int|null $duration The duration of the score in seconds
	 * @param list<int>|null $tagIds optional list of tag ids to link
	 * @param array{id?: int, index?: int}|null $scoreBook Score book info (id and/or index). Set id to null to remove from book.
	 *
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerScore, array{}> the updated score
	 *
	 * @throws OCSBadRequestException If the score is not found
	 * @throws Exception
	 * @throws \Throwable If adding/removing tags fails
	 *
	 * 200: Successful update of the score
	 *
	 * @psalm-suppress PossiblyUnusedParam - extracted from request params
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PATCH', url: '/scores/{id}')]
	public function patchScore(
		int $id,
		?string $title = null,
		?array $titlesShort = null,
		?string $composer = null,
		?string $arranger = null,
		?string $publisher = null,
		?int $year = null,
		?float $difficulty = null,
		?array $medleyContents = null,
		?string $defects = null,
		?string $physicalCopiesStatus = null,
		?string $digitalStatus = null,
		?array $gemaIds = null,
		?int $duration = null,
		?array $tagIds = null,
		?array $scoreBook = null,
	): DataResponse {
		// authorization will be handled in services
		$score = $this->callService(fn () => $this->scoreService->getScoreById($id));
		$params = $this->request->getParams();

		// drop NC-added "_route" param if exists
		unset($params['_route']);

		// Handle score book info separately
		$scoreBookInfo = null;
		$hasScoreBook = array_key_exists('scoreBook', $params);

		if ($hasScoreBook) {
			/** @var array{id?: int|null, index?: int|null}|null $scoreBookParam */
			$scoreBookParam = $params['scoreBook'];
			$scoreBookInfo = [];
			if ($scoreBookParam === null) {
				// Setting scoreBook to null means remove from book
				$scoreBookInfo['scoreBookId'] = null;
			} else {
				if (array_key_exists('id', $scoreBookParam)) {
					$scoreBookInfo['scoreBookId'] = $scoreBookParam['id'];
				}
				if (array_key_exists('index', $scoreBookParam)) {
					$scoreBookInfo['index'] = $scoreBookParam['index'];
				}
			}
		}

		// Remove score book param from regular field updates
		unset($params['scoreBook']);
		/** @var string $field
		 * @psalm-suppress MixedAssignment
		 * @psalm-suppress MixedArgumentTypeCoercion
		 */
		foreach ($params as $field => $value) {
			if ($field === 'tagIds') {
				continue;
			} // handled separately in service
			$score->{'set' . ucfirst($field)}($value);
		}

		$updated = $this->callService(fn () => $this->scoreService->updateScore($score, $tagIds, $scoreBookInfo));
		return new DataResponse($updated, Http::STATUS_OK);
	}

	/**
	 * Delete a specific score
	 *
	 * @param int $id The ID of the score to delete
	 * @return DataResponse<Http::STATUS_NO_CONTENT, null, array{}> empty response
	 *
	 * 204: Successful deletion of the score
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException if the score does not exist
	 * @throws OCSForbiddenException if the user does not have permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/scores/{id}')]
	public function deleteScore(int $id): DataResponse {
		$this->callService(fn () => $this->scoreService->deleteScoreById($id));
		return new DataResponse(null, Http::STATUS_NO_CONTENT);
	}

	/**
	 * Get all comments for a specific score
	 *
	 * @param int $id The ID of the score
	 *
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerComment>, array{}> the list of comments
	 *
	 * 200: Successful response with the list of comments
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException if the request is invalid
	 * @throws OCSForbiddenException if the user does not have permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/scores/{id}/comments')]
	public function getScoreComments(int $id): DataResponse {
		$comments = $this->callService(fn () => $this->commentService->getCommentsForScore($id));
		return new DataResponse($comments);
	}

	/**
	 * Create a new comment for a specific score
	 *
	 * @param int $id The ID of the score
	 * @param string $content The content of the comment
	 * @param string $userId The user ID of the commenter
	 * @param int $creationDate The creation date timestamp
	 *
	 * @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerComment, array{}> the created comment
	 *
	 * 201: Successful creation of the comment
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException if the request is invalid
	 * @throws OCSForbiddenException if the user does not have permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/scores/{id}/comments')]
	public function postScoreComment(int $id, string $content, string $userId, int $creationDate): DataResponse {
		$comment = Comment::fromParams([
			'content' => $content,
			'userId' => $userId,
			'creationDate' => $creationDate,
			'scoreId' => $id,
		]);

		$created = $this->callService(fn () => $this->commentService->createComment($comment));
		return new DataResponse($created, Http::STATUS_CREATED);
	}

	/**
	 * Get all folder collections for a specific score
	 *
	 * @param int $id The ID of the score
	 *
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerFolderCollectionScore>, array{}> the list of folder collection information
	 *
	 * 200: Successful response with the list of folder collections
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException if the request is invalid
	 * @throws OCSForbiddenException if the user does not have permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/scores/{id}/foldercollections')]
	public function getScoreFolderCollections(int $id): DataResponse {
		$folderCollections = $this->callService(fn () => $this->folderCollectionService->getFolderCollectionsForScore($id));
		return new DataResponse($folderCollections);
	}

	/**
	 * Get the setlists a specific score appears in (only setlists the user may see)
	 *
	 * @param int $id The ID of the score
	 * @param int|null $limit Maximum number of setlists to return (default 50, max 500)
	 * @param string|null $cursor Cursor from a previous response. Explicit limit/sortBy/sortOrder must match the cursor.
	 * @param 'creation'|'date'|'name'|null $sortBy Sort field (default date)
	 * @param 'ASC'|'DESC'|'asc'|'desc'|null $sortOrder Sort order (default DESC)
	 *
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerSetlistPage, array{}> the setlists and pagination info
	 *
	 * 200: Successful response with the page of setlists
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException if the parameters are invalid
	 * @throws OCSForbiddenException if the user does not have permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/scores/{id}/setlists')]
	public function getScoreSetlists(int $id, ?int $limit = null, ?string $cursor = null, ?string $sortBy = null, ?string $sortOrder = null): DataResponse {
		$page = $this->callService(fn () => $this->setlistService->getSetlistsForScore($id, $limit, $cursor, $sortBy, $sortOrder));
		return new DataResponse($page);
	}

	/**
	 * Get all parts for a specific score
	 *
	 * @param int $id The ID of the score
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerPart>, array{}> the list of parts
	 *
	 * 200: Successful response with the list of parts
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/scores/{id}/parts')]
	public function getScoreParts(int $id): DataResponse {
		return new DataResponse($this->callService(fn () => $this->partService->getPartsForScore($id)));
	}

	/**
	 * Create a new part for a specific score
	 *
	 * @param int $id The ID of the score
	 * @param string $title The title of the part
	 * @param string|null $description The optional description of the part
	 * @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerPart, array{}> the created part
	 *
	 * 201: Successful creation of the part
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/scores/{id}/parts')]
	public function postPart(int $id, string $title, ?string $description = null): DataResponse {
		$part = $this->callService(fn () => $this->partService->createPart($id, $title, $description));
		return new DataResponse($part, Http::STATUS_CREATED);
	}

	/**
	 * Get a score's conductors score variants
	 *
	 * @param int $id Parent score ID
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerConductorsScore>, array{}> Conductors scores
	 *
	 * 200: Successful response with the conductors scores
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/scores/{id}/conductors-score')]
	public function getScoreConductorsScores(int $id): DataResponse {
		return new DataResponse($this->callService(fn () => $this->conductorsScoreService->getForScore($id)));
	}

	/**
	 * Create a full or condensed conductors score for a score
	 *
	 * @param int $id Parent score ID
	 * @param 'full'|'condensed' $type Variant type
	 * @param string|null $description Optional description
	 * @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerConductorsScore, array{}> Created conductors score
	 *
	 * 201: Conductors score created successfully
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/scores/{id}/conductors-score')]
	public function postScoreConductorsScore(int $id, string $type, ?string $description = null): DataResponse {
		$created = $this->callService(fn () => $this->conductorsScoreService->create($id, $type, $description));
		return new DataResponse($created, Http::STATUS_CREATED);
	}
}
