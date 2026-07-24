<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Board\Services;

use Karasuno\ProjectManager\Domain\Board\Models\Board;
use Karasuno\ProjectManager\Domain\Board\Repositories\BoardRepositoryInterface;
use Karasuno\ProjectManager\Domain\Stage\Services\StageService;

defined( 'ABSPATH' ) || exit;

/**
 * Class BoardService
 *
 * Handles business logic operations on Boards (creating, updating, deleting).
 *
 * @package Karasuno\ProjectManager\Domain\Board\Services
 */
class BoardService {
	/**
	 * Board repository instance.
	 *
	 * @var BoardRepositoryInterface
	 */
	protected BoardRepositoryInterface $boardRepository;

	/**
	 * Stage service instance.
	 *
	 * @var StageService
	 */
	protected StageService $stageService;

	/**
	 * Constructor.
	 *
	 * @param BoardRepositoryInterface $boardRepository Board data operations interface.
	 * @param StageService             $stageService    Stage service dependency.
	 */
	public function __construct( BoardRepositoryInterface $boardRepository, StageService $stageService ) {
		$this->boardRepository = $boardRepository;
		$this->stageService    = $stageService;
	}

	/**
	 * Create a new board and seed it with default stages.
	 *
	 * @param array $data       Board data map.
	 * @param int   $created_by WordPress User ID.
	 * @return Board
	 */
	public function createBoard( array $data, int $created_by ): Board {
		$board = new Board();
		$board->fill(
			array(
				'title'       => sanitize_text_field( $data['title'] ),
				'description' => isset( $data['description'] ) ? sanitize_textarea_field( $data['description'] ) : null,
				'type'        => isset( $data['type'] ) ? sanitize_text_field( $data['type'] ) : 'to-do',
				'created_by'  => $created_by,
			)
		);

		$this->boardRepository->save( $board );

		// Seed standard Kanban workflow stages
		$default_stages = array(
			array(
				'title'      => __( 'To Do', 'karasuno-project-manager' ),
				'color'      => '#6b7280',
				'position'   => 1000,
				'is_default' => 1,
			),
			array(
				'title'      => __( 'In Progress', 'karasuno-project-manager' ),
				'color'      => '#3b82f6',
				'position'   => 2000,
				'is_default' => 0,
			),
			array(
				'title'      => __( 'Done', 'karasuno-project-manager' ),
				'color'      => '#10b981',
				'position'   => 3000,
				'is_default' => 0,
			),
		);

		foreach ( $default_stages as $stage_data ) {
			$this->stageService->createStage( (int) $board->id, $stage_data );
		}

		do_action( 'karasuno/board_created', $board );

		return $board;
	}

	/**
	 * Update a board record.
	 *
	 * @param int   $id   Board ID.
	 * @param array $data Map of updated values.
	 * @return Board
	 */
	public function updateBoard( int $id, array $data ): Board {
		$board = $this->boardRepository->findOrFail( $id );

		if ( isset( $data['title'] ) ) {
			$board->title = sanitize_text_field( $data['title'] );
		}
		if ( isset( $data['description'] ) ) {
			$board->description = sanitize_textarea_field( $data['description'] );
		}
		if ( isset( $data['background'] ) ) {
			$board->background = sanitize_text_field( $data['background'] );
		}

		$this->boardRepository->save( $board );

		do_action( 'karasuno/board_updated', $board );

		return $board;
	}

	/**
	 * Delete a board and all associated resources.
	 *
	 * @param int $id Board ID.
	 * @return bool
	 */
	public function deleteBoard( int $id ): bool {
		$board = $this->boardRepository->findOrFail( $id );

		// Delete stages (which automatically cleans up tasks)
		$stages = $board->stages;
		foreach ( $stages as $stage ) {
			$this->stageService->deleteStage( (int) $stage->id );
		}

		$result = $this->boardRepository->delete( $board );

		if ( $result ) {
			do_action( 'karasuno/board_deleted', $id );
		}

		return $result;
	}
}
