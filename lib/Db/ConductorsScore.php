<?php

declare(strict_types=1);

namespace OCA\OrchestraScoresManager\Db;

use JsonSerializable;
use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * ConductorsScore entity representing one conductor's score variant for a score.
 *
 * @psalm-suppress PropertyNotSetInConstructor
 * @method int getId()
 * @method void setId(int $value)
 * @method int getScoreId()
 * @method void setScoreId(int $value)
 * @method string getType()
 * @method void setType(string $value)
 * @method string|null getDescription()
 * @method void setDescription(?string $value)
 */
class ConductorsScore extends Entity implements JsonSerializable {
	protected int $scoreId = 0;
	protected string $type = '';
	protected ?string $description = null;

	/**
	 * Initialize the database field types.
	 */
	public function __construct() {
		$this->addType('scoreId', Types::BIGINT);
		$this->addType('type', Types::STRING);
		$this->addType('description', Types::STRING);
	}

	/**
	 * Serialize the conductors score for API responses.
	 *
	 * @return array{id: int, scoreId: int, type: string, description: string|null}
	 */
	public function jsonSerialize(): array {
		return [
			'id' => $this->id,
			'scoreId' => $this->scoreId,
			'type' => $this->type,
			'description' => $this->description,
		];
	}
}
