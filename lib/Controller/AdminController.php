<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Controller;

use OCA\OrchestraScoresManager\Service\ConfigService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\Attribute\PasswordConfirmationRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCSController;
use OCP\IRequest;

/** @psalm-suppress UnusedClass - Controller discovered by NextCloud framework */
#[OpenAPI(scope: OpenAPI::SCOPE_ADMINISTRATION)]
class AdminController extends OCSController {
	public function __construct(
		string $appName,
		IRequest $request,
		private ConfigService $configService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Get current list of groups allowed to edit scores
	 *
	 * @return DataResponse<Http::STATUS_OK, array{editGroups: list<string>}, array{}> Current settings
	 *
	 * 200: Successful response with the list of groups
	 */
	#[ApiRoute(verb: 'GET', url: '/admin/editGroups')]
	public function getEditGroups(): DataResponse {
		return new DataResponse([
			'editGroups' => $this->configService->getAllowedEditGroups(),
		]);
	}

	/**
	 * Update which groups are allowed to edit scores
	 *
	 * @param list<string> $editGroups List of group IDs allowed to edit
	 * @return DataResponse<Http::STATUS_OK, array{editGroups: list<string>}, array{}> Updated settings
	 * @throws OCSBadRequestException If input validation fails
	 *
	 * 200: Successful update of settings
	 * 400: Invalid input data
	 */
	#[OpenAPI(scope: OpenAPI::SCOPE_ADMINISTRATION)]
	#[PasswordConfirmationRequired]
	#[ApiRoute(verb: 'POST', url: '/admin/editGroups')]
	public function postEditGroups(array $editGroups = []): DataResponse {
		// Update settings
		$this->configService->setAllowedEditGroups($editGroups);

		return new DataResponse(['editGroups' => $this->configService->getAllowedEditGroups()]);
	}

	/**
	 * Get the explicitly configured availability of score fields
	 *
	 * @return DataResponse<Http::STATUS_OK, array{fields: array<string, bool>}, array{}> Current settings
	 * @psalm-return DataResponse<Http::STATUS_OK, array{fields: \stdClass}, array{}>
	 *
	 * 200: Successful response with the score field availability settings
	 */
	#[ApiRoute(verb: 'GET', url: '/admin/availableScoreFields')]
	public function getAvailableScoreFields(): DataResponse {
		return new DataResponse([
			'fields' => (object)$this->configService->getAvailableScoreFields(),
		]);
	}

	/**
	 * Update the availability of score metadata fields
	 *
	 * Fields without an explicit setting are available by default.
	 *
	 * @param array<string, bool> $fields Explicit field availability settings
	 * @return DataResponse<Http::STATUS_OK, array{fields: array<string, bool>}, array{}> Updated settings
	 * @psalm-return DataResponse<Http::STATUS_OK, array{fields: \stdClass}, array{}>
	 * @throws OCSBadRequestException If input validation fails
	 *
	 * 200: Successful update of settings
	 * 400: Invalid input data
	 */
	#[OpenAPI(scope: OpenAPI::SCOPE_ADMINISTRATION)]
	#[PasswordConfirmationRequired]
	#[ApiRoute(verb: 'POST', url: '/admin/availableScoreFields')]
	public function postAvailableScoreFields(array $fields): DataResponse {
		$allowedFields = [
			'titlesShort',
			'composer',
			'arranger',
			'publisher',
			'year',
			'difficulty',
			'duration',
			'medleyContents',
			'gemaIds',
			'defects',
			'digitalStatus',
			'physicalCopiesStatus',
			'tags',
		];

		foreach ($fields as $field => $available) {
			/** @psalm-suppress DocblockTypeContradiction - Validate untrusted API input */
			if (!in_array($field, $allowedFields, true) || !is_bool($available)) {
				throw new OCSBadRequestException('Invalid score field availability setting');
			}
		}

		$this->configService->setAvailableScoreFields($fields);

		return new DataResponse([
			'fields' => (object)$this->configService->getAvailableScoreFields(),
		]);
	}
}
