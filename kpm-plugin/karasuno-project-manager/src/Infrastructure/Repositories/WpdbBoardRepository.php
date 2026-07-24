<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Repositories;

use Karasuno\ProjectManager\Domain\Board\Repositories\BoardRepositoryInterface;
use Karasuno\ProjectManager\Domain\Board\Models\Board;
use Karasuno\ProjectManager\Domain\Team\Models\BoardMember;
use Karasuno\ProjectManager\Infrastructure\Database\ORM\Collection;

defined( 'ABSPATH' ) || exit;

/**
 * Class WpdbBoardRepository
 *
 * concrete Repository for Board database operations using $wpdb ORM.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Repositories
 */
class WpdbBoardRepository implements BoardRepositoryInterface {
	/**
	 * Find a board by ID.
	 *
	 * @param int $id Board ID.
	 * @return Board|null
	 */
	public function find( int $id ): ?Board {
		return Board::find( $id );
	}

	/**
	 * Find a board or throw an exception.
	 *
	 * @param int $id Board ID.
	 * @return Board
	 * @throws \Exception When board not found.
	 */
	public function findOrFail( int $id ): Board {
		return Board::findOrFail( $id );
	}

	/**
	 * Retrieve all boards that a specific user has access to.
	 *
	 * @param int $user_id WordPress User ID.
	 * @return Collection
	 */
	public function allForUser( int $user_id ): Collection {
		// If user has site admin capability, allow access to all boards
		if ( user_can( $user_id, 'manage_options' ) ) {
			return Board::query()->orderBy( 'position', 'asc' )->get();
		}

		// Query board memberships
		$memberships = BoardMember::query()
			->where( 'user_id', $user_id )
			->get();

		$member_board_ids = array_map(
			function ( $bm ) {
				return (int) $bm->board_id;
			},
			$memberships->all()
		);

		// Also include boards created by this user
		$created_boards = Board::query()
			->where( 'created_by', $user_id )
			->get();

		$created_board_ids = array_map(
			function ( $b ) {
				return (int) $b->id;
			},
			$created_boards->all()
		);

		$all_ids = array_unique( array_merge( $member_board_ids, $created_board_ids ) );

		if ( ! empty( $all_ids ) ) {
			return Board::query()
				->whereIn( 'id', $all_ids )
				->orderBy( 'position', 'asc' )
				->get();
		}

		return new Collection( [] );
	}


	/**
	 * Save the board record.
	 *
	 * @param Board $board Board instance.
	 * @return bool
	 */
	public function save( Board $board ): bool {
		return $board->save();
	}

	/**
	 * Delete the board record.
	 *
	 * @param Board $board Board instance.
	 * @return bool
	 */
	public function delete( Board $board ): bool {
		return $board->delete();
	}
}
