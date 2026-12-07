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
use OCP\AppFramework\OCSController;
use OCP\IRequest;

/**
 * @psalm-import-type OrchestraScoresManagerPartVariant from ResponseDefinitions
 * @psalm-suppress UnusedClass - Controller discovered by NextCloud framework
 */
#[OpenAPI(scope: OpenAPI::SCOPE_DEFAULT)]
class PartVariantApiController extends OCSController {
	use ServiceExceptionBridgeTrait;

	public function __construct(
		string $appName,
		IRequest $request,
		private readonly PartVariantService $partVariantService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Get a part variant by ID
	 *
	 * @param int $id Part variant ID
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerPartVariant, array{}> Part variant
	 *
	 * 200: Successful response with the part variant
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/part-variants/{id}')]
	public function getPartVariant(int $id): DataResponse {
		return new DataResponse($this->callService(fn () => $this->partVariantService->getPartVariantById($id)));
	}

	/**
	 * Update a part variant using PATCH semantics
	 *
	 * @param int $id Part variant ID
	 * @param int|null $notationPresetId Replacement notation preset ID
	 * @param array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null $clef Replacement clef payload
	 * @param array{diatonic: int, chromatic: int, octave: int}|null $transposition Replacement transposition payload
	 * @param string|null $description Replacement description
	 * @return DataResponse<Http::STATUS_OK, OrchestraScoresManagerPartVariant, array{}> Updated part variant
	 *
	 * 200: Part variant updated successfully
	 */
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

	/**
	 * Delete a part variant
	 *
	 * @param int $id Part variant ID
	 * @return DataResponse<Http::STATUS_OK, array{}, array{}> Empty response
	 *
	 * 200: Part variant deleted successfully
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/part-variants/{id}')]
	public function deletePartVariant(int $id): DataResponse {
		$this->callService(fn () => $this->partVariantService->deletePartVariant($id));
		return new DataResponse([]);
	}

	/**
	 * @throws OCSBadRequestException If a notation value has the wrong type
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
			if (array_key_exists('octave', $clef) && !is_int($clef['octave'])) {
				throw new OCSBadRequestException('The clef octave must be an integer');
			}
			if (array_key_exists('line', $clef) && $clef['line'] !== null && !is_int($clef['line'])) {
				throw new OCSBadRequestException('The clef line must be an integer or null');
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
