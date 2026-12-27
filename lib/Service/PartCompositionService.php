<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Service;

use OCP\DB\Exception;
use OCP\IDBConnection;
use Throwable;

/**
 * Coordinate score parts and their notation variants.
 */
class PartCompositionService {
	/** @psalm-suppress PossiblyUnusedMethod - Constructor used by DI container */
	public function __construct(
		private readonly PartService $partService,
		private readonly PartVariantService $partVariantService,
		private readonly IDBConnection $db,
	) {
	}

	/**
	 * Get score parts with all variants using a bounded number of queries.
	 *
	 * @param int $scoreId Score ID
	 * @return list<array{part: array{id: int, scoreId: int, title: string, description: string|null}, variants: list<array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null}>}>
	 * @throws \InvalidArgumentException If the score does not exist
	 * @throws Exception
	 */
	public function getForScore(int $scoreId): array {
		$parts = $this->partService->getPartsForScore($scoreId);
		$variantsByPart = [];
		foreach ($this->partVariantService->getPartVariantsForScore($scoreId) as $variant) {
			$variantsByPart[$variant['partId']][] = $variant;
		}

		return array_map(
			static fn (array $part): array => [
				'part' => $part,
				'variants' => $variantsByPart[$part['id']] ?? [],
			],
			$parts,
		);
	}

	/**
	 * Create a part and all its variants in one transaction.
	 *
	 * @param int $scoreId Score ID
	 * @param string $title Part title
	 * @param string|null $description Part description
	 * @param list<array{notationPresetId?: int|null, clef?: array{id: int}|array{sign: string, line?: int|null, octave?: int, title?: string|null}|null, transposition?: array{diatonic: int, chromatic: int, octave: int}|null, description?: string|null}> $variants Variant drafts
	 * @return array{part: array{id: int, scoreId: int, title: string, description: string|null}, variants: list<array{id: int, partId: int, clefId: int, transposition: array{diatonic: int, chromatic: int, octave: int}, notationPresetId: int|null, description: string|null}>}
	 * @throws \InvalidArgumentException If the part or variant input is invalid
	 * @throws Exception
	 * @throws Throwable
	 */
	public function createForScore(int $scoreId, string $title, ?string $description, array $variants): array {
		$this->db->beginTransaction();
		try {
			$part = $this->partService->createPart($scoreId, $title, $description);
			$createdVariants = [];
			foreach ($variants as $variant) {
				$createdVariants[] = $this->partVariantService->createPartVariantInTransaction(
					$part['id'],
					$variant['notationPresetId'] ?? null,
					$variant['clef'] ?? null,
					$variant['transposition'] ?? null,
					$variant['description'] ?? null,
				);
			}
			$this->db->commit();
			return ['part' => $part, 'variants' => $createdVariants];
		} catch (Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}
}
