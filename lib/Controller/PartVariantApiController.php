<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Controller;

use OCA\OrchestraScoresManager\ResponseDefinitions;
use OCA\OrchestraScoresManager\Service\PartVariantService;
use OCA\OrchestraScoresManager\Utility\NotationInputValidator;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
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
		[$notationPresetId, $clef, $transposition] = NotationInputValidator::validateTypes($notationPresetId, $clef, $transposition, strictClefFields: true);
		$variant = $this->callService(fn () => $this->partVariantService->findPartVariantEntity($id));
		$updated = $this->callService(fn () => $this->partVariantService->updatePartVariant(
			$variant,
			$notationPresetId,
			$clef,
			$transposition,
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

}
