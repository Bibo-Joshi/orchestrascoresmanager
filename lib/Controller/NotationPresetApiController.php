<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Controller;

use OCA\OrchestraScoresManager\ResponseDefinitions;
use OCA\OrchestraScoresManager\Service\NotationPresetService;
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
 * @psalm-import-type OrchestraScoresManagerNotationPreset from ResponseDefinitions
 * @psalm-import-type OrchestraScoresManagerClefInput from ResponseDefinitions
 * @psalm-import-type OrchestraScoresManagerTransposition from ResponseDefinitions
 * @psalm-suppress UnusedClass - Controller discovered by NextCloud framework
 */
#[OpenAPI(scope: OpenAPI::SCOPE_DEFAULT)]
class NotationPresetApiController extends OCSController {
	use ServiceExceptionBridgeTrait;

	/**
	 * Create the notation preset API controller.
	 *
	 * @param string $appName Application name
	 * @param IRequest $request Current request
	 * @param NotationPresetService $notationPresetService Notation preset service
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly NotationPresetService $notationPresetService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Return all notation presets
	 *
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerNotationPreset>, array{}> Available presets
	 *
	 * 200: Successful response with the preset list
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/notation-presets')]
	public function getNotationPresets(): DataResponse {
		$presets = $this->callService(fn () => $this->notationPresetService->getAllNotationPresets());
		return new DataResponse($presets);
	}

	/**
	 * Create a notation preset with an existing or new clef
	 *
	 * @param OrchestraScoresManagerClefInput $clef Clef ID or new clef notation
	 * @param OrchestraScoresManagerTransposition $transposition Preset transposition
	 * @param string $title Preset title
	 * @param string|null $description Optional description
	 * @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerNotationPreset, array{}> Created preset
	 *
	 * 201: Successful creation of the notation preset
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/notation-presets')]
	public function postNotationPreset(array $clef, array $transposition, string $title, ?string $description = null): DataResponse {
		$preset = $this->callService(fn () => $this->notationPresetService->createNotationPreset($clef, $transposition, $title, $description));
		return new DataResponse($preset, Http::STATUS_CREATED);
	}

	/**
	 * Get a notation preset by ID
	 *
	 * @param int $id Preset ID
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerNotationPreset, array{}> Preset
	 *
	 * 200: Successful response with the notation preset
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/notation-presets/{id}')]
	public function getNotationPreset(int $id): DataResponse {
		$preset = $this->callService(fn () => $this->notationPresetService->getNotationPresetById($id));
		return new DataResponse($preset);
	}

	/**
	 * Update a notation preset using PATCH semantics
	 *
	 * @param int $id Preset ID
	 * @param OrchestraScoresManagerClefInput|null $clef Optional clef ID or new clef notation
	 * @param OrchestraScoresManagerTransposition|null $transposition Replacement transposition
	 * @param string|null $title Replacement title
	 * @param string|null $description Replacement description
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerNotationPreset, array{}> Updated preset
	 *
	 * 200: Successful update of the notation preset
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PATCH', url: '/notation-presets/{id}')]
	public function patchNotationPreset(
		int $id,
		?array $clef = null,
		?array $transposition = null,
		?string $title = null,
		?string $description = null,
	): DataResponse {
		$preset = $this->callService(fn () => $this->notationPresetService->findNotationPresetEntity($id));
		$updated = $this->callService(fn () => $this->notationPresetService->updateNotationPreset($preset, $clef, $transposition, $title, $description));
		return new DataResponse($updated, Http::STATUS_OK);
	}

	/**
	 * Delete a notation preset
	 *
	 * @param int $id Preset ID
	 * @return DataResponse<Http::STATUS_OK, array{}, array{}> Empty response
	 *
	 * 200: Successful deletion of the notation preset
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/notation-presets/{id}')]
	public function deleteNotationPreset(int $id): DataResponse {
		$this->callService(fn () => $this->notationPresetService->deleteNotationPreset($id));
		return new DataResponse([]);
	}
}
