<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Db\Scope;

use OCA\OrchestraScoresManager\Db\Part;
use OCA\OrchestraScoresManager\Db\PartMapper;
use OCA\OrchestraScoresManager\Db\Score;
use OCA\OrchestraScoresManager\Db\ScoreBookScoreLinkMapper;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Db\ScoreTagLinkMapper;
use OCA\OrchestraScoresManager\Db\TagMapper;
use OCA\OrchestraScoresManager\Policy\PartPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Policy\Scope\EntityScopeInterface;
use OCA\OrchestraScoresManager\Policy\Scope\PartScope;
use OCA\OrchestraScoresManager\Service\PermissionService;

final class PartScopeTest extends ScopePolicyTestCase {
	protected function tableName(): string {
		return 'osm_parts';
	}

	protected function createPolicy(PermissionService $permissionService): PolicyInterface {
		return new PartPolicy($permissionService);
	}

	protected function createScope(PermissionService $permissionService): EntityScopeInterface {
		return new PartScope($permissionService);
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
		$mapper = new PartMapper($this->db);
		$rows = [];
		foreach (['Flute', 'Oboe'] as $title) {
			$part = new Part();
			$part->setScoreId($score->getId());
			$part->setTitle($title);
			$part = $mapper->insert($part);
			$rows[$part->getId()] = $part;
		}
		return $rows;
	}
}
