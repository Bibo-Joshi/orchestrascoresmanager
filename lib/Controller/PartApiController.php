<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Controller;

use OCA\OrchestraScoresManager\ResponseDefinitions;
use OCA\OrchestraScoresManager\Service\PartService;
use OCA\OrchestraScoresManager\Service\PartVariantService;
use OCA\OrchestraScoresManager\Utility\NotationInputValidator;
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
 * @psalm-import-type OrchestraScoresManagerPartVariant from ResponseDefinitions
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
		private readonly PartVariantService $partVariantService,
	) {
		parent::__construct($appName, $request);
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

	/**
	 * Get all variants for a part
	 *
	 * @param int $id Parent part ID
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerPartVariant>, array{}> Part variants
	 *
	 * 200: Successful response with the part variants
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/parts/{id}/variants')]
	public function getPartVariants(int $id): DataResponse {
		return new DataResponse($this->callService(fn () => $this->partVariantService->getPartVariantsForPart($id)));
	}

	/**
	 * Create a variant for a part
	 *
	 * @param int $id Parent part ID
	 * @param mixed $notationPresetId Existing notation preset ID
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null $clef Existing clef ID or a new clef payload
	 * @param array{diatonic: int, chromatic: int, octave: int}|null $transposition Complete transposition payload
	 * @param string|null $description Optional variant description
	 * @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerPartVariant, array{}> Created part variant
	 *
	 * 201: Part variant created successfully
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/parts/{id}/variants')]
	public function postPartVariant(int $id, mixed $notationPresetId = null, mixed $clef = null, mixed $transposition = null, ?string $description = null): DataResponse {
		[$notationPresetId, $clef, $transposition] = NotationInputValidator::validateTypes($notationPresetId, $clef, $transposition);
		$variant = $this->callService(fn () => $this->partVariantService->createPartVariant(
			$id,
			$notationPresetId,
			$clef,
			$transposition,
			$description,
		));
		return new DataResponse($variant, Http::STATUS_CREATED);
	}

}
