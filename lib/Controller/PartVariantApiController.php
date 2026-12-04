<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Controller;

use OCA\OrchestraScoresManager\ResponseDefinitions;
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
 * @psalm-import-type OrchestraScoresManagerPartVariant from ResponseDefinitions
 * @psalm-suppress UnusedClass - Controller discovered by NextCloud framework
 */
#[OpenAPI(scope: OpenAPI::SCOPE_DEFAULT)]
class PartVariantApiController extends OCSController {
	use ServiceExceptionBridgeTrait;

	/**
	 * Create the part variant API controller.
	 *
	 * @param string $appName Application name
	 * @param IRequest $request Current request
	 * @param PartVariantService $partVariantService Part variant service
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly PartVariantService $partVariantService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Get all notation variants for a part
	 *
	 * @param int $id Part ID
	 * @return DataResponse<Http::STATUS_OK, list<OrchestraScoresManagerPartVariant>, array{}> Part variants
	 *
	 * 200: Successful response with the variants
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/parts/{id}/variants')]
	public function getPartVariants(int $id): DataResponse {
		$variants = $this->callService(fn () => $this->partVariantService->getForPart($id));
		return new DataResponse($variants);
	}

	/**
	 * Create a variant using a preset or explicit clef and transposition
	 *
	 * @param int $id Part ID
	 * @param int|null $notationPresetId Existing preset ID
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null $clef Existing or new clef
	 * @param array{diatonic: int, chromatic: int, octave: int}|null $transposition Variant transposition
	 * @param string|null $description Optional description
	 * @return DataResponse<Http::STATUS_CREATED, OrchestraScoresManagerPartVariant, array{}> Created variant
	 *
	 * 201: Successful creation of the variant
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/parts/{id}/variants')]
	public function postPartVariant(
		int $id,
		mixed $notationPresetId = null,
		mixed $clef = null,
		mixed $transposition = null,
		?string $description = null,
	): DataResponse {
		$this->validateNotationTypes($notationPresetId, $clef, $transposition);
		$variant = $this->callService(fn () => $this->partVariantService->create(
			$id,
			is_int($notationPresetId) ? $notationPresetId : null,
			is_array($clef) ? $clef : null,
			is_array($transposition) ? $transposition : null,
			$description,
		));
		return new DataResponse($variant, Http::STATUS_CREATED);
	}

	/**
	 * Get a variant by ID
	 *
	 * @param int $id Variant ID
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerPartVariant, array{}> Variant
	 *
	 * 200: Successful response with the variant
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/part-variants/{id}')]
	public function getPartVariant(int $id): DataResponse {
		$variant = $this->callService(fn () => $this->partVariantService->get($id));
		return new DataResponse($variant);
	}

	/**
	 * Update a variant using PATCH semantics
	 *
	 * @param int $id Variant ID
	 * @param int|null $notationPresetId Replacement preset ID
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null $clef Replacement clef
	 * @param array{diatonic: int, chromatic: int, octave: int}|null $transposition Replacement transposition
	 * @param string|null $description Replacement description
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerPartVariant, array{}> Updated variant
	 *
	 * 200: Successful update of the variant
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PATCH', url: '/part-variants/{id}')]
	public function patchPartVariant(
		int $id,
		mixed $notationPresetId = null,
		mixed $clef = null,
		mixed $transposition = null,
		?string $description = null,
	): DataResponse {
		$this->validateNotationTypes($notationPresetId, $clef, $transposition);
		$variant = $this->callService(fn () => $this->partVariantService->find($id));
		$updated = $this->callService(fn () => $this->partVariantService->update(
			$variant,
			is_int($notationPresetId) ? $notationPresetId : null,
			is_array($clef) ? $clef : null,
			is_array($transposition) ? $transposition : null,
			$description,
		));
		return new DataResponse($updated, Http::STATUS_OK);
	}

	/**
	 * Delete a part variant
	 *
	 * @param int $id Variant ID
	 * @return DataResponse<Http::STATUS_OK, array{}, array{}> Empty response
	 *
	 * 200: Successful deletion of the variant
	 * 400: Bad request
	 * 403: Forbidden
	 * @throws OCSBadRequestException If the request is invalid
	 * @throws OCSForbiddenException If the user lacks permission
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/part-variants/{id}')]
	public function deletePartVariant(int $id): DataResponse {
		$this->callService(fn () => $this->partVariantService->delete($id));
		return new DataResponse([]);
	}

	/**
	 * Check transport types without applying notation business rules.
	 *
	 * @param mixed $notationPresetId Preset identifier
	 * @param mixed $clef Clef request value
	 * @param mixed $transposition Transposition request value
	 * @throws OCSBadRequestException If any supplied value has the wrong type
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
			if (array_key_exists('id', $clef) && !is_int($clef['id'])) {
				throw new OCSBadRequestException('The clef ID must be an integer');
			}
			if (array_key_exists('line', $clef) && $clef['line'] !== null && !is_int($clef['line'])) {
				throw new OCSBadRequestException('The clef line must be an integer or null');
			}
			if (array_key_exists('octave', $clef) && !is_int($clef['octave'])) {
				throw new OCSBadRequestException('The clef octave must be an integer');
			}
			if (array_key_exists('sign', $clef) && !is_string($clef['sign'])) {
				throw new OCSBadRequestException('The clef sign must be a string');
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
