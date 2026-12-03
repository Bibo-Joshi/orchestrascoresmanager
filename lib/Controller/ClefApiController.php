<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Controller;

use OCA\OrchestraScoresManager\ResponseDefinitions;
use OCA\OrchestraScoresManager\Service\ClefService;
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
 * @psalm-import-type OrchestraScoresManagerClef from ResponseDefinitions
 * @psalm-suppress UnusedClass - Controller discovered by NextCloud framework
 */
#[OpenAPI(scope: OpenAPI::SCOPE_DEFAULT)]
class ClefApiController extends OCSController {
	use ServiceExceptionBridgeTrait;

	/**
	 * Create the clef API controller.
	 *
	 * @param string $appName Application name
	 * @param IRequest $request Current request
	 * @param ClefService $clefService Clef service
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly ClefService $clefService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Return all clefs
	 *
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerClef>, array{}> Available clefs
	 *
	 * 200: Successful response with the clef list
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/clefs')]
	public function getClefs(): DataResponse {
		$clefs = $this->callService(fn () => $this->clefService->getAllClefs());
		return new DataResponse($clefs);
	}

	/**
	 * Create a clef or return an identical existing clef
	 *
	 * @param string $sign Clef sign
	 * @param int|null $line Clef line for G, C, or F clefs
	 * @param int $octave Clef octave
	 * @param string|null $title Optional clef title
	 * @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerClef, array{}> Reused or created clef
	 *
	 * 201: Successful creation or reuse of the clef
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/clefs')]
	public function postClef(string $sign, ?int $line = null, int $octave = 0, ?string $title = null): DataResponse {
		$clef = $this->callService(fn () => $this->clefService->createClef($sign, $line, $octave, $title));
		return new DataResponse($clef, Http::STATUS_CREATED);
	}

	/**
	 * Get a clef by ID
	 *
	 * @param int $id Clef ID
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerClef, array{}> Clef
	 *
	 * 200: Successful response with the clef
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/clefs/{id}')]
	public function getClef(int $id): DataResponse {
		$clef = $this->callService(fn () => $this->clefService->getClefById($id));
		return new DataResponse($clef);
	}

	/**
	 * Update a clef. A change affects all notation presets that reference it
	 *
	 * @param int $id Clef ID
	 * @param string|null $sign Replacement sign
	 * @param int|null $line Replacement line
	 * @param int|null $octave Replacement octave
	 * @param string|null $title Replacement title
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerClef, array{}> Updated clef
	 *
	 * 200: Successful update of the clef
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PATCH', url: '/clefs/{id}')]
	public function patchClef(
		int $id,
		?string $sign = null,
		?int $line = null,
		?int $octave = null,
		?string $title = null,
	): DataResponse {
		$clef = $this->callService(fn () => $this->clefService->findClefEntity($id));
		$updated = $this->callService(fn () => $this->clefService->updateClef($clef, $sign, $line, $octave, $title));
		return new DataResponse($updated, Http::STATUS_OK);
	}

	/**
	 * Delete a clef that is not referenced by a notation preset
	 *
	 * @param int $id Clef ID
	 * @return DataResponse<Http::STATUS_OK, array{}, array{}> Empty response
	 *
	 * 200: Successful deletion of the clef
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/clefs/{id}')]
	public function deleteClef(int $id): DataResponse {
		$this->callService(fn () => $this->clefService->deleteClef($id));
		return new DataResponse([]);
	}
}
