<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Controller;

use OCA\OrchestraScoresManager\ResponseDefinitions;
use OCA\OrchestraScoresManager\Service\PartService;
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
 * @psalm-import-type OrchestraScoresManagerPart from ResponseDefinitions
 * @psalm-suppress UnusedClass - Controller discovered by NextCloud framework
 */
#[OpenAPI(scope: OpenAPI::SCOPE_DEFAULT)]
class PartApiController extends OCSController {
	use ServiceExceptionBridgeTrait;

	/**
	 * Create the parts API controller.
	 *
	 * @param string $appName Application name
	 * @param IRequest $request Current request
	 * @param PartService $partService Part service
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly PartService $partService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Get all parts for a score
	 *
	 * @param int $id Score ID
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerPart>, array{}> Score parts
	 *
	 * 200: Successful response with the parts
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/scores/{id}/parts')]
	public function getScoreParts(int $id): DataResponse {
		$parts = $this->callService(fn () => $this->partService->getPartsForScore($id));
		return new DataResponse($parts);
	}

	/**
	 * Create a part for a score
	 *
	 * @param int $id Score ID
	 * @param string $title Part title
	 * @param string|null $description Optional description
	 * @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerPart, array{}> Created part
	 *
	 * 201: Successful creation of the part
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/scores/{id}/parts')]
	public function postPart(int $id, string $title, ?string $description = null): DataResponse {
		$part = $this->callService(fn () => $this->partService->createPart($id, $title, $description));
		return new DataResponse($part, Http::STATUS_CREATED);
	}

	/**
	 * Get a part by ID
	 *
	 * @param int $id Part ID
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerPart, array{}> Part
	 *
	 * 200: Successful response with the part
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/parts/{id}')]
	public function getPart(int $id): DataResponse {
		$part = $this->callService(fn () => $this->partService->getPartById($id));
		return new DataResponse($part);
	}

	/**
	 * Update a part using PATCH semantics
	 *
	 * @param int $id Part ID
	 * @param string|null $title Replacement title
	 * @param string|null $description Replacement description
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerPart, array{}> Updated part
	 *
	 * 200: Successful update of the part
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PATCH', url: '/parts/{id}')]
	public function patchPart(int $id, ?string $title = null, ?string $description = null): DataResponse {
		$part = $this->callService(fn () => $this->partService->findPartEntity($id));
		$updated = $this->callService(fn () => $this->partService->updatePart($part, $title, $description));
		return new DataResponse($updated, Http::STATUS_OK);
	}

	/**
	 * Delete a part and all of its variants
	 *
	 * @param int $id Part ID
	 * @return DataResponse<Http::STATUS_OK, array{}, array{}> Empty response
	 *
	 * 200: Successful deletion of the part
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/parts/{id}')]
	public function deletePart(int $id): DataResponse {
		$this->callService(fn () => $this->partService->deletePart($id));
		return new DataResponse([]);
	}
}
