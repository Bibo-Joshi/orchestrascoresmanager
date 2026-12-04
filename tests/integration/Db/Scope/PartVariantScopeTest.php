<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Db\Scope;

use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\ClefMapper;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Db\PartMapper;
use OCA\OrchestraScoresManager\Db\PartVariant;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Db\Score;
use OCA\OrchestraScoresManager\Db\ScoreBookScoreLinkMapper;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Db\ScoreTagLinkMapper;
use OCA\OrchestraScoresManager\Db\TagMapper;
use OCA\OrchestraScoresManager\Policy\PartVariantPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Policy\Scope\EntityScopeInterface;
use OCA\OrchestraScoresManager\Policy\Scope\PartVariantScope;
use OCA\OrchestraScoresManager\Service\PermissionService;

final class PartVariantScopeTest extends ScopePolicyTestCase {
	protected function tableName(): string {
		return 'osm_part_variants';
	}

	protected function createPolicy(PermissionService $permissionService): PolicyInterface {
		return new PartVariantPolicy($permissionService);
	}

	protected function createScope(PermissionService $permissionService): EntityScopeInterface {
		return new PartVariantScope($permissionService);
	}

	protected function seed(): array {
		$scoreMapper = new ScoreMapper(
			$this->db,
			new ScoreTagLinkMapper($this->db),
			new TagMapper($this->db),
			new ScoreBookScoreLinkMapper($this->db),
		);
		$score = new Score();
		$score->setTitle('Score');
		$score = $scoreMapper->insert($score);

		$part = new Part();
		$part->setScoreId($score->getId());
		$part->setTitle('Flute');
		$part = (new PartMapper($this->db))->insert($part);
		$clef = Clef::fromParams(['sign' => 'G', 'line' => 2, 'octave' => 0, 'title' => null]);
		$clef = (new ClefMapper($this->db, new NotationPresetMapper($this->db), new PartVariantMapper($this->db)))->insert($clef);

		$mapper = new PartVariantMapper($this->db);
		$rows = [];
		foreach ([0, 1] as $diatonic) {
			$variant = PartVariant::fromParams([
				'partId' => $part->getId(),
				'clefId' => $clef->getId(),
				'transpositionDiatonic' => $diatonic,
				'transpositionChromatic' => 0,
				'transpositionOctave' => 0,
				'notationPresetId' => null,
				'description' => null,
			]);
			$variant = $mapper->insert($variant);
			$rows[$variant->getId()] = $variant;
		}
		return $rows;
	}
}
