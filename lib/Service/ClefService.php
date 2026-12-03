<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use InvalidArgumentException;
use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\ClefMapper;
use OCA\OrchestraScoresManager\Db\Enum\ClefSign;
use OCA\OrchestraScoresManager\Policy\ClefPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\DB\Exception;
use OCP\IL10N;

/**
 * Business operations for clefs.
 */
class ClefService {
	private const MAX_TITLE_LENGTH = 160;

	/**
	 * Create the clef service.
	 *
	 * @param ClefMapper $clefMapper Clef mapper
	 * @param AuthorizationService $authorizationService Policy authorization service
	 * @param ClefPolicy $clefPolicy Clef authorization policy
	 * @param IL10N $l Localization service
	 * @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container
	 */
	public function __construct(
		private readonly ClefMapper $clefMapper,
		private readonly AuthorizationService $authorizationService,
		private readonly ClefPolicy $clefPolicy,
		private readonly IL10N $l,
	) {
	}

	/**
	 * Find a clef entity by ID.
	 *
	 * @param int $id Clef ID
	 * @return Clef Found clef entity
	 * @throws InvalidArgumentException If the clef does not exist
	 * @throws Exception
	 */
	public function findClefEntity(int $id): Clef {
		$this->authorizationService->authorizePolicy($this->clefPolicy, PolicyInterface::ACTION_READ);
		try {
			return $this->clefMapper->find($id);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			throw new InvalidArgumentException($this->l->t('Clef not found'));
		}
	}

	/**
	 * Find and serialize a clef by ID.
	 *
	 * @param int $id Clef ID
	 * @return array{id: int, sign: string, line: int|null, octave: int, title: string|null} Serialized clef
	 * @throws InvalidArgumentException If the clef does not exist
	 * @throws Exception
	 */
	public function getClefById(int $id): array {
		return $this->findClefEntity($id)->jsonSerialize();
	}

	/**
	 * Return all clefs as serialized API objects.
	 *
	 * @return list<array{id: int, sign: string, line: int|null, octave: int, title: string|null}> Clefs
	 * @throws Exception
	 */
	public function getAllClefs(): array {
		$this->authorizationService->authorizePolicy($this->clefPolicy, PolicyInterface::ACTION_READ);
		return array_map(static fn (Clef $clef): array => $clef->jsonSerialize(), $this->clefMapper->findAll());
	}

	/**
	 * Find a matching clef or create it after validating the notation tuple.
	 *
	 * @param string $sign Clef sign
	 * @param int|null $line Clef line
	 * @param int $octave Clef octave
	 * @param string|null $title Optional clef title
	 * @return Clef Reused or newly created clef
	 * @throws InvalidArgumentException If the clef parameters are invalid
	 * @throws Exception
	 */
	public function createClef(string $sign, ?int $line = null, int $octave = 0, ?string $title = null): Clef {
		$this->authorizationService->authorizePolicy($this->clefPolicy, PolicyInterface::ACTION_CREATE);

		$sign = trim($sign);
		$title = $this->normalize($title);
		$this->validateNotation($sign, $line, $octave, $title);

		$existing = $this->clefMapper->findByNotation($sign, $line, $octave, $title);
		if ($existing !== null) {
			return $existing;
		}

		$clef = Clef::fromParams([
			'sign' => $sign,
			'line' => $line,
			'octave' => $octave,
			'title' => $title,
		]);
		return $this->clefMapper->insert($clef);
	}

	/**
	 * Update a clef using PATCH semantics.
	 *
	 * Updating a clef affects every notation preset that references it.
	 *
	 * @param Clef $clef Existing clef entity
	 * @param string|null $sign Replacement sign, or null to leave unchanged
	 * @param int|null $line Replacement line, or null to leave unchanged
	 * @param int|null $octave Replacement octave, or null to leave unchanged
	 * @param string|null $title Replacement title, or null to leave unchanged
	 * @return array{id: int, sign: string, line: int|null, octave: int, title: string|null} Updated serialized clef
	 * @throws InvalidArgumentException If the clef parameters conflict or are invalid
	 * @throws Exception
	 */
	public function updateClef(
		Clef $clef,
		?string $sign = null,
		?int $line = null,
		?int $octave = null,
		?string $title = null,
	): array {
		$this->authorizationService->authorizePolicy($this->clefPolicy, PolicyInterface::ACTION_UPDATE, $clef);

		$newSign = $sign === null ? $clef->getSign() : trim($sign);
		$newLine = $line ?? $clef->getLine();
		$newOctave = $octave ?? $clef->getOctave();
		$newTitle = $title === null ? $clef->getTitle() : $this->normalize($title);
		$this->validateNotation($newSign, $newLine, $newOctave, $newTitle);

		$existing = $this->clefMapper->findByNotation($newSign, $newLine, $newOctave, $newTitle);
		if ($existing !== null && $existing->getId() !== $clef->getId()) {
			throw new InvalidArgumentException($this->l->t('A clef with this notation already exists'));
		}

		$clef->setSign($newSign);
		$clef->setLine($newLine);
		$clef->setOctave($newOctave);
		$clef->setTitle($newTitle);
		return $this->clefMapper->update($clef)->jsonSerialize();
	}

	/**
	 * Delete a clef that is not referenced by any notation preset.
	 *
	 * @param int $id Clef ID
	 * @throws InvalidArgumentException If the clef is missing or still referenced
	 * @throws Exception
	 */
	public function deleteClef(int $id): void {
		$this->authorizationService->authorizePolicy($this->clefPolicy, PolicyInterface::ACTION_DELETE);
		$clef = $this->findClefEntity($id);
		if ($this->clefMapper->isInUse($id)) {
			throw new InvalidArgumentException($this->l->t('Clef is still in use'));
		}
		$this->clefMapper->delete($clef);
	}

	/**
	 * Resolve an existing clef ID or find-or-create a new clef payload.
	 *
	 * @param array $input Existing-ID form or new-clef form
	 * @return Clef Resolved clef
	 * @throws InvalidArgumentException If the input is malformed or the clef does not exist
	 * @throws Exception
	 */
	public function resolveClef(array $input): Clef {
		$action = array_key_exists('id', $input) ? PolicyInterface::ACTION_READ : PolicyInterface::ACTION_CREATE;
		$this->authorizationService->authorizePolicy($this->clefPolicy, $action);

		if (array_key_exists('id', $input)) {
			if (count($input) !== 1 || !is_int($input['id'])) {
				throw new InvalidArgumentException($this->l->t('Invalid clef input'));
			}
			try {
				return $this->clefMapper->find($input['id']);
			} catch (DoesNotExistException|MultipleObjectsReturnedException) {
				throw new InvalidArgumentException($this->l->t('Clef not found'));
			}
		}

		$allowedKeys = ['sign', 'line', 'octave', 'title'];
		if (
			!array_key_exists('sign', $input)
			|| array_diff(array_keys($input), $allowedKeys) !== []
			|| !is_string($input['sign'])
			|| (array_key_exists('line', $input) && $input['line'] !== null && !is_int($input['line']))
			|| (array_key_exists('octave', $input) && !is_int($input['octave']))
			|| (array_key_exists('title', $input) && $input['title'] !== null && !is_string($input['title']))
		) {
			throw new InvalidArgumentException($this->l->t('Invalid clef input'));
		}

		return $this->createClef(
			$input['sign'],
			$input['line'] ?? null,
			$input['octave'] ?? 0,
			$input['title'] ?? null,
		);
	}

	/**
	 * Validate a full clef tuple.
	 *
	 * @param string $sign Clef sign
	 * @param int|null $line Clef line
	 * @param int $octave Clef octave
	 * @param string|null $title Optional title
	 * @throws InvalidArgumentException If any value is invalid
	 */
	private function validateNotation(string $sign, ?int $line, int $octave, ?string $title): void {
		$clefSign = ClefSign::tryFrom($sign);
		if ($clefSign === null) {
			throw new InvalidArgumentException($this->l->t('Unsupported clef sign "%s"', [$sign]));
		}
		if (in_array($clefSign, [ClefSign::G, ClefSign::C, ClefSign::F], true) && ($line === null || $line < 1 || $line > 5)) {
			throw new InvalidArgumentException($this->l->t('G, C, and F clefs require a line between 1 and 5'));
		}
		if (in_array($clefSign, [ClefSign::PERCUSSION, ClefSign::TAB], true) && $line !== null) {
			throw new InvalidArgumentException($this->l->t('Percussion and TAB clefs must not have a line'));
		}
		if ($octave < -2 || $octave > 2) {
			throw new InvalidArgumentException($this->l->t('Clef octave must be between -2 and 2'));
		}
		if ($title !== null && mb_strlen($title) > self::MAX_TITLE_LENGTH) {
			throw new InvalidArgumentException($this->l->t('Clef title must not be longer than %d characters', [self::MAX_TITLE_LENGTH]));
		}
	}

	/**
	 * Trim a nullable string and map empty strings to null.
	 *
	 * @param string|null $value Input value
	 * @return string|null Normalized value
	 */
	private function normalize(?string $value): ?string {
		if ($value === null) {
			return null;
		}
		$value = trim($value);
		return $value === '' ? null : $value;
	}
}
