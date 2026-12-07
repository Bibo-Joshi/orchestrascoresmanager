<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Tests\integration\Db\Scope;

use OCA\OrchestraScoresManager\Db\Clef;
use OCA\OrchestraScoresManager\Db\ClefMapper;
use OCA\OrchestraScoresManager\Db\NotationPreset;
use OCA\OrchestraScoresManager\Db\NotationPresetMapper;
use OCA\OrchestraScoresManager\Db\PartVariantMapper;
use OCA\OrchestraScoresManager\Policy\NotationPresetPolicy;
use OCA\OrchestraScoresManager\Policy\PolicyInterface;
use OCA\OrchestraScoresManager\Policy\Scope\EntityScopeInterface;
use OCA\OrchestraScoresManager\Policy\Scope\NotationPresetScope;
use OCA\OrchestraScoresManager\Service\PermissionService;

/**
 * Integration test for NotationPresetScope and NotationPresetPolicy.
 */
final class NotationPresetScopeTest extends ScopePolicyTestCase {
	/**
	 * @return string Table name filtered by the scope
	 */
	protected function tableName(): string {
		return 'osm_notation_presets';
	}

	/**
	 * @param PermissionService $permissionService Permission service
	 * @return PolicyInterface Matching policy
	 */
	protected function createPolicy(PermissionService $permissionService): PolicyInterface {
		return new NotationPresetPolicy($permissionService);
	}

	/**
	 * @param PermissionService $permissionService Permission service
	 * @return EntityScopeInterface Matching query scope
	 */
	protected function createScope(PermissionService $permissionService): EntityScopeInterface {
		return new NotationPresetScope($permissionService);
	}

	/**
	 * Seed notation presets for scope comparisons.
	 *
	 * @return array<int, object> Seeded presets indexed by ID
	 */
	protected function seed(): array {
		$presetMapper = new NotationPresetMapper($this->db);
		$clefMapper = new ClefMapper($this->db, $presetMapper, new PartVariantMapper($this->db));
		$clef = new Clef();
		$clef->setSign('G');
		$clef->setLine(2);
		$clef = $clefMapper->insert($clef);
		$rows = [];
		foreach (['Flute', 'Oboe'] as $title) {
			$preset = new NotationPreset();
			$preset->setClefId($clef->getId());
			$preset->setTitle($title);
			$preset = $presetMapper->insert($preset);
			$rows[$preset->getId()] = $preset;
		}
		return $rows;
	}
}
