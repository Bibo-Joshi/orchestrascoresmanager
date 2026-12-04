<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Db\Scope;

use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\ClefMapper;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Policy\ClefPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Policy\Scope\ClefScope;
use OCA\OrchestraScoresManager\Policy\Scope\EntityScopeInterface;
use OCA\OrchestraScoresManager\Service\PermissionService;

/**
 * Integration test for ClefScope and ClefPolicy.
 */
final class ClefScopeTest extends ScopePolicyTestCase {
	/**
	 * @return string Table name filtered by the scope
	 */
	protected function tableName(): string {
		return 'osm_clefs';
	}

	/**
	 * @param PermissionService $permissionService Permission service
	 * @return PolicyInterface Matching policy
	 */
	protected function createPolicy(PermissionService $permissionService): PolicyInterface {
		return new ClefPolicy($permissionService);
	}

	/**
	 * @param PermissionService $permissionService Permission service
	 * @return EntityScopeInterface Matching query scope
	 */
	protected function createScope(PermissionService $permissionService): EntityScopeInterface {
		return new ClefScope($permissionService);
	}

	/**
	 * Seed clefs for scope comparisons.
	 *
	 * @return array<int, object> Seeded clefs indexed by ID
	 */
	protected function seed(): array {
		$mapper = new ClefMapper($this->db, new NotationPresetMapper($this->db), new PartVariantMapper($this->db));
		$rows = [];
		foreach ([['G', 2], ['F', 4]] as [$sign, $line]) {
			$clef = new Clef();
			$clef->setSign($sign);
			$clef->setLine($line);
			$clef = $mapper->insert($clef);
			$rows[$clef->getId()] = $clef;
		}
		return $rows;
	}
}
