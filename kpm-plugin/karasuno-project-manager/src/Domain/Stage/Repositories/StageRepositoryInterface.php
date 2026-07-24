<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Stage\Repositories;

use Karasuno\ProjectManager\Domain\Stage\Models\Stage;
use Karasuno\ProjectManager\Infrastructure\Database\ORM\Collection;

defined( 'ABSPATH' ) || exit;

/**
 * Interface StageRepositoryInterface
 *
 * Contract for Stage data operations.
 *
 * @package Karasuno\ProjectManager\Domain\Stage\Repositories
 */
interface StageRepositoryInterface {
	/**
	 * Find a stage by ID.
	 *
	 * @param int $id Stage ID.
	 * @return Stage|null
	 */
	public function find( int $id ): ?Stage;

	/**
	 * Find a stage or throw an exception.
	 *
	 * @param int $id Stage ID.
	 * @return Stage
	 * @throws \Exception When stage is not found.
	 */
	public function findOrFail( int $id ): Stage;

	/**
	 * Retrieve all stages belonging to a specific board.
	 *
	 * @param int $board_id Board ID.
	 * @return Collection
	 */
	public function allForBoard( int $board_id ): Collection;

	/**
	 * Save the stage record.
	 *
	 * @param Stage $stage Stage instance.
	 * @return bool
	 */
	public function save( Stage $stage ): bool;

	/**
	 * Delete the stage record.
	 *
	 * @param Stage $stage Stage instance.
	 * @return bool
	 */
	public function delete( Stage $stage ): bool;
}
