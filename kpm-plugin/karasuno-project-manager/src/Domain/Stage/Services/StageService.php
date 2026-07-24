<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Stage\Services;

use Karasuno\ProjectManager\Domain\Stage\Models\Stage;
use Karasuno\ProjectManager\Domain\Stage\Repositories\StageRepositoryInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Class StageService
 *
 * Handles Kanban columns (Stages) sorting, editing, and deleting logic.
 *
 * @package Karasuno\ProjectManager\Domain\Stage\Services
 */
class StageService {
	/**
	 * Stage repository instance.
	 *
	 * @var StageRepositoryInterface
	 */
	protected StageRepositoryInterface $stageRepository;

	/**
	 * Constructor.
	 *
	 * @param StageRepositoryInterface $stageRepository Stage operations repository.
	 */
	public function __construct( StageRepositoryInterface $stageRepository ) {
		$this->stageRepository = $stageRepository;
	}

	/**
	 * Create a new stage column.
	 *
	 * @param int   $board_id Board ID.
	 * @param array $data     Stage data values.
	 * @return Stage
	 */
	public function createStage( int $board_id, array $data ): Stage {
		$stage = new Stage();
		$stage->fill(
			array(
				'board_id'   => $board_id,
				'title'      => sanitize_text_field( $data['title'] ),
				'color'      => isset( $data['color'] ) ? sanitize_text_field( $data['color'] ) : '#6b7280',
				'position'   => isset( $data['position'] ) ? (int) $data['position'] : 0,
				'is_default' => isset( $data['is_default'] ) ? (int) $data['is_default'] : 0,
				'wip_limit'  => isset( $data['wip_limit'] ) ? (int) $data['wip_limit'] : null,
			)
		);

		$this->stageRepository->save( $stage );

		do_action( 'karasuno/stage_created', $stage );

		return $stage;
	}

	/**
	 * Update an existing stage.
	 *
	 * @param int   $id   Stage ID.
	 * @param array $data Map of updated values.
	 * @return Stage
	 */
	public function updateStage( int $id, array $data ): Stage {
		$stage = $this->stageRepository->findOrFail( $id );

		if ( isset( $data['title'] ) ) {
			$stage->title = sanitize_text_field( $data['title'] );
		}
		if ( isset( $data['color'] ) ) {
			$stage->color = sanitize_text_field( $data['color'] );
		}
		if ( isset( $data['position'] ) ) {
			$stage->position = (int) $data['position'];
		}
		if ( isset( $data['wip_limit'] ) ) {
			$stage->wip_limit = (int) $data['wip_limit'];
		}

		$this->stageRepository->save( $stage );

		do_action( 'karasuno/stage_updated', $stage );

		return $stage;
	}

	/**
	 * Delete a stage column and delete associated tasks.
	 *
	 * @param int $id Stage ID.
	 * @return bool
	 */
	public function deleteStage( int $id ): bool {
		$stage = $this->stageRepository->findOrFail( $id );

		$tasks = $stage->tasks;
		foreach ( $tasks as $task ) {
			$task->delete();
		}

		$result = $this->stageRepository->delete( $stage );

		if ( $result ) {
			do_action( 'karasuno/stage_deleted', $id );
		}

		return $result;
	}

	/**
	 * Reorder stages positions.
	 *
	 * @param array $stage_ids List of Stage IDs in sorted order.
	 * @return void
	 */
	public function reorderStages( array $stage_ids ): void {
		foreach ( $stage_ids as $index => $id ) {
			$stage = $this->stageRepository->find( (int) $id );
			if ( $stage ) {
				$stage->position = ( $index + 1 ) * 1000;
				$this->stageRepository->save( $stage );
			}
		}

		do_action( 'karasuno/stages_reordered', $stage_ids );
	}
}
