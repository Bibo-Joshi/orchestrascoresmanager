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
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null} $clef Clef ID or new clef notation
	 * @param array{diatonic: int, chromatic: int, octave: int} $transposition Preset transposition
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
		$this->validateClefInput($clef);
		$this->validateTranspositionInput($transposition);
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
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null $clef Optional clef ID or new clef notation
	 * @param array{diatonic: int, chromatic: int, octave: int}|null $transposition Replacement transposition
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
		if ($clef !== null) {
			$this->validateClefInput($clef);
		}
		if ($transposition !== null) {
			$this->validateTranspositionInput($transposition);
		}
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

	/**
	 * Check scalar types in a clef request object; semantic validation belongs to ClefService.
	 *
	 * @param array $clef Clef request object
	 * @throws OCSBadRequestException If a provided field has the wrong type
	 */
	private function validateClefInput(array $clef): void {
		if (
			(array_key_exists('id', $clef) && !is_int($clef['id']))
			|| (array_key_exists('sign', $clef) && !is_string($clef['sign']))
			|| (array_key_exists('line', $clef) && $clef['line'] !== null && !is_int($clef['line']))
			|| (array_key_exists('octave', $clef) && !is_int($clef['octave']))
			|| (array_key_exists('title', $clef) && $clef['title'] !== null && !is_string($clef['title']))
		) {
			throw new OCSBadRequestException('Clef fields have invalid types');
		}
	}

	/**
	 * Check scalar types in a transposition object; semantic validation belongs to NotationPresetService.
	 *
	 * @param array $transposition Transposition request object
	 * @throws OCSBadRequestException If a provided field has the wrong type
	 */
	private function validateTranspositionInput(array $transposition): void {
		foreach (['diatonic', 'chromatic', 'octave'] as $field) {
			if (array_key_exists($field, $transposition) && !is_int($transposition[$field])) {
				throw new OCSBadRequestException('Transposition fields must be integers');
			}
		}
	}
}
