<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Db\Scope;

use OCA\OrchestraScoresManager\Db\ConductorsScore;
use OCA\OrchestraScoresManager\Db\ConductorsScoreMapper;
use OCA\OrchestraScoresManager\Db\Score;
use OCA\OrchestraScoresManager\Db\ScoreBookScoreLinkMapper;
use OCA\OrchestraScoresManager\Db\ScoreMapper;
use OCA\OrchestraScoresManager\Db\ScoreTagLinkMapper;
use OCA\OrchestraScoresManager\Db\TagMapper;
use OCA\OrchestraScoresManager\Policy\ConductorsScorePolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Policy\Scope\ConductorsScoreScope;
use OCA\OrchestraScoresManager\Policy\Scope\EntityScopeInterface;
use OCA\OrchestraScoresManager\Service\PermissionService;

final class ConductorsScoreScopeTest extends ScopePolicyTestCase {
	protected function tableName(): string {
		return 'osm_conductors_scores';
	}

	protected function createPolicy(PermissionService $permissionService): PolicyInterface {
		return new ConductorsScorePolicy($permissionService);
	}

	protected function createScope(PermissionService $permissionService): EntityScopeInterface {
		return new ConductorsScoreScope($permissionService);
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

		$mapper = new ConductorsScoreMapper($this->db);
		$rows = [];
		foreach (['full', 'condensed'] as $type) {
			$entity = new ConductorsScore();
			$entity->setScoreId($score->getId());
			$entity->setType($type);
			$entity = $mapper->insert($entity);
			$rows[$entity->getId()] = $entity;
		}
		return $rows;
	}
}
