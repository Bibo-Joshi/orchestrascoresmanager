<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Controller;

use OCA\OrchestraScoresManager\ResponseDefinitions;
use OCA\OrchestraScoresManager\Service\ConductorsScoreService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\AppFramework\OCSController;
use OCP\IRequest;

/**
 * @psalm-import-type OrchestraScoresManagerConductorsScore from ResponseDefinitions
 * @psalm-suppress UnusedClass - Controller discovered by NextCloud framework
 */
#[OpenAPI(scope: OpenAPI::SCOPE_DEFAULT)]
class ConductorsScoreApiController extends OCSController {
	use ServiceExceptionBridgeTrait;

	/**
	 * Create the conductors score API controller.
	 *
	 * @param string $appName Application name
	 * @param IRequest $request Current request
	 * @param ConductorsScoreService $conductorsScoreService Conductors score service
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly ConductorsScoreService $conductorsScoreService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Get a score's conductors score variants
	 *
	 * @param int $id Parent score ID
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerConductorsScore>, array{}> At most one full and one condensed conductors score
	 *
	 * 200: Successful response with the conductors scores
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/scores/{id}/conductors-score')]
	public function getForScore(int $id): DataResponse {
		$scores = $this->callService(fn () => $this->conductorsScoreService->getForScore($id));
		return new DataResponse($scores, Http::STATUS_OK);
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
	public function postForScore(int $id, string $type, ?string $description = null): DataResponse {
		$created = $this->callService(fn () => $this->conductorsScoreService->create($id, $type, $description));
		return new DataResponse($created, Http::STATUS_CREATED);
	}

	/**
	 * Get a conductors score by ID
	 *
	 * @param int $id Conductors score ID
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerConductorsScore, array{}> Conductors score
	 *
	 * 200: Successful response with the conductors score
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/conductors-scores/{id}')]
	public function get(int $id): DataResponse {
		$conductorsScore = $this->callService(fn () => $this->conductorsScoreService->get($id));
		return new DataResponse($conductorsScore, Http::STATUS_OK);
	}

	/**
	 * Update a conductors score description using PATCH semantics
	 *
	 * The parent score ID and variant type are immutable. If supplied, they must match the existing values.
	 *
	 * @param int $id Conductors score ID
	 * @param int|null $scoreId Parent score ID, which cannot be changed
	 * @param 'full'|'condensed'|null $type Variant type, which cannot be changed
	 * @param string|null $description Replacement description
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerConductorsScore, array{}> Updated conductors score
	 *
	 * 200: Conductors score updated successfully
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PATCH', url: '/conductors-scores/{id}')]
	public function patch(
		int $id,
		?int $scoreId = null,
		?string $type = null,
		?string $description = null,
	): DataResponse {
		$conductorsScore = $this->callService(fn () => $this->conductorsScoreService->find($id));
		$updated = $this->callService(fn () => $this->conductorsScoreService->update($conductorsScore, $scoreId, $type, $description));
		return new DataResponse($updated, Http::STATUS_OK);
	}

	/**
	 * Delete a conductors score
	 *
	 * @param int $id Conductors score ID
	 * @return DataResponse<Http::STATUS_OK, array{}, array{}> Empty response
	 *
	 * 200: Conductors score deleted successfully
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/conductors-scores/{id}')]
	public function delete(int $id): DataResponse {
		$this->callService(fn () => $this->conductorsScoreService->delete($id));
		return new DataResponse([]);
	}
}
