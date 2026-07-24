<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Repositories;

use Karasuno\ProjectManager\Domain\Stage\Repositories\StageRepositoryInterface;
use Karasuno\ProjectManager\Domain\Stage\Models\Stage;
use Karasuno\ProjectManager\Infrastructure\Database\ORM\Collection;

defined( 'ABSPATH' ) || exit;

/**
 * Class WpdbStageRepository
 *
 * concrete Repository for Stage database operations using $wpdb ORM.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Repositories
 */
class WpdbStageRepository implements StageRepositoryInterface {
	/**
	 * Find a stage by ID.
	 *
	 * @param int $id Stage ID.
	 * @return Stage|null
	 */
	public function find( int $id ): ?Stage {
		return Stage::find( $id );
	}

	/**
	 * Find a stage or throw an exception.
	 *
	 * @param int $id Stage ID.
	 * @return Stage
	 * @throws \Exception When stage not found.
	 */
	public function findOrFail( int $id ): Stage {
		return Stage::findOrFail( $id );
	}

	/**
	 * Retrieve all stages belonging to a specific board.
	 *
	 * @param int $board_id Board ID.
	 * @return Collection
	 */
	public function allForBoard( int $board_id ): Collection {
		return Stage::query()
			->where( 'board_id', $board_id )
			->orderBy( 'position', 'asc' )
			->get();
	}

	/**
	 * Save the stage record.
	 *
	 * @param Stage $stage Stage instance.
	 * @return bool
	 */
	public function save( Stage $stage ): bool {
		return $stage->save();
	}

	/**
	 * Delete the stage record.
	 *
	 * @param Stage $stage Stage instance.
	 * @return bool
	 */
	public function delete( Stage $stage ): bool {
		return $stage->delete();
	}
}
