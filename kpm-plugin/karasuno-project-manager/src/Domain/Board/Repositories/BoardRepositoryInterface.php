<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Board\Repositories;

use Karasuno\ProjectManager\Domain\Board\Models\Board;
use Karasuno\ProjectManager\Infrastructure\Database\ORM\Collection;

defined( 'ABSPATH' ) || exit;

/**
 * Interface BoardRepositoryInterface
 *
 * Contract for Board data operations.
 *
 * @package Karasuno\ProjectManager\Domain\Board\Repositories
 */
interface BoardRepositoryInterface {
	/**
	 * Find a board by ID.
	 *
	 * @param int $id Board ID.
	 * @return Board|null
	 */
	public function find( int $id ): ?Board;

	/**
	 * Find a board or throw an exception.
	 *
	 * @param int $id Board ID.
	 * @return Board
	 * @throws \Exception When board is not found.
	 */
	public function findOrFail( int $id ): Board;

	/**
	 * Retrieve all boards that a specific user has access to.
	 *
	 * @param int $user_id WordPress User ID.
	 * @return Collection
	 */
	public function allForUser( int $user_id ): Collection;

	/**
	 * Save the board record.
	 *
	 * @param Board $board Board instance.
	 * @return bool
	 */
	public function save( Board $board ): bool;

	/**
	 * Delete the board record.
	 *
	 * @param Board $board Board instance.
	 * @return bool
	 */
	public function delete( Board $board ): bool;
}
