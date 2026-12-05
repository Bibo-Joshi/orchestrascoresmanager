<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Controller;

use OCA\OrchestraScoresManager\ResponseDefinitions;
use OCA\OrchestraScoresManager\Service\PartService;
use OCA\OrchestraScoresManager\Service\PartVariantService;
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

	/** @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerPartVariant>, array{}> */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/parts/{id}/variants')]
	public function getPartVariants(int $id): DataResponse {
		return new DataResponse($this->callService(fn () => $this->partVariantService->getPartVariantsForPart($id)));
	}

	/** @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerPartVariant, array{}> */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/parts/{id}/variants')]
	public function postPartVariant(int $id, mixed $notationPresetId = null, mixed $clef = null, mixed $transposition = null, ?string $description = null): DataResponse {
		$this->validateNotationTypes($notationPresetId, $clef, $transposition);
		$variant = $this->callService(fn () => $this->partVariantService->createPartVariant(
			$id,
			is_int($notationPresetId) ? $notationPresetId : null,
			is_array($clef) ? $clef : null,
			is_array($transposition) ? $transposition : null,
			$description,
		));
		return new DataResponse($variant, Http::STATUS_CREATED);
	}

	/** @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerPartVariant, array{}> */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/part-variants/{id}')]
	public function getPartVariant(int $id): DataResponse {
		return new DataResponse($this->callService(fn () => $this->partVariantService->getPartVariantById($id)));
	}

	/** @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerPartVariant, array{}> */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PATCH', url: '/part-variants/{id}')]
	public function patchPartVariant(int $id, mixed $notationPresetId = null, mixed $clef = null, mixed $transposition = null, ?string $description = null): DataResponse {
		$this->validateNotationTypes($notationPresetId, $clef, $transposition);
		$variant = $this->callService(fn () => $this->partVariantService->findPartVariantEntity($id));
		$updated = $this->callService(fn () => $this->partVariantService->updatePartVariant(
			$variant,
			is_int($notationPresetId) ? $notationPresetId : null,
			is_array($clef) ? $clef : null,
			is_array($transposition) ? $transposition : null,
			$description,
		));
		return new DataResponse($updated, Http::STATUS_OK);
	}

	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/part-variants/{id}')]
	public function deletePartVariant(int $id): DataResponse {
		$this->callService(fn () => $this->partVariantService->deletePartVariant($id));
		return new DataResponse([]);
	}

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
			if (array_key_exists('id', $clef) && !is_int($clef['id'])) {
				throw new OCSBadRequestException('The clef ID must be an integer');
			}
			if (array_key_exists('octave', $clef) && !is_int($clef['octave'])) {
				throw new OCSBadRequestException('The clef octave must be an integer');
			}
			if (array_key_exists('sign', $clef) && !is_string($clef['sign'])) {
				throw new OCSBadRequestException('The clef sign must be a string');
			}
			if (array_key_exists('line', $clef) && $clef['line'] !== null && !is_int($clef['line'])) {
				throw new OCSBadRequestException('The clef line must be an integer or null');
			}
			if (array_key_exists('title', $clef) && $clef['title'] !== null && !is_string($clef['title'])) {
				throw new OCSBadRequestException('The clef title must be a string or null');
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
}
