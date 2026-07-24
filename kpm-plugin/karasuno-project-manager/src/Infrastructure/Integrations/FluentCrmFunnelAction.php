<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class FluentCrmFunnelAction
 *
 * Custom FluentCRM funnel action for creating tasks.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Integrations
 */
class FluentCrmFunnelAction extends \FluentCrm\App\Services\Funnel\BaseAction {
	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->actionName = 'kpm_create_task';
		$this->priority   = 20;
		parent::__construct();
	}

	/**
	 * Get settings schema.
	 *
	 * @return array
	 */
	public function getSettings(): array {
		return [
			'title'       => __( 'Create Karasuno Task', 'karasuno-project-manager' ),
			'description' => __( 'Create a task in Karasuno Project Manager when this stage is reached', 'karasuno-project-manager' ),
			'icon'        => 'dashicons-clipboard',
			'settings'    => [
				'board_id'   => [
					'type'        => 'select',
					'label'       => __( 'Select Board', 'karasuno-project-manager' ),
					'placeholder' => __( 'Select Board', 'karasuno-project-manager' ),
					'options'     => $this->getBoardsOptions(),
				],
				'stage_id'   => [
					'type'        => 'select',
					'label'       => __( 'Select Stage', 'karasuno-project-manager' ),
					'placeholder' => __( 'Select Stage', 'karasuno-project-manager' ),
					'options'     => [],
				],
				'task_title' => [
					'type'        => 'text',
					'label'       => __( 'Task Title', 'karasuno-project-manager' ),
					'placeholder' => 'e.g., Follow up with {{contact.first_name}}',
				],
				'task_desc'  => [
					'type'        => 'textarea',
					'label'       => __( 'Task Description', 'karasuno-project-manager' ),
					'placeholder' => 'Enter description. You can use contact placeholders.',
				],
			],
		];
	}

	/**
	 * Execute action.
	 *
	 * @param mixed $contact   Contact model.
	 * @param mixed $sequence  Sequence element.
	 * @param mixed $funnelSub Subscription details.
	 * @return void
	 */
	public function handle( $contact, $sequence, $funnelSub ): void {
		$settings = $funnelSub->settings;
		$board_id = (int) ( $settings['board_id'] ?? 0 );
		$stage_id = (int) ( $settings['stage_id'] ?? 0 );

		if ( $board_id <= 0 ) {
			return;
		}

		$title = $this->parsePlaceholders( $settings['task_title'] ?? 'New Task', $contact );
		$desc  = $this->parsePlaceholders( $settings['task_desc'] ?? '', $contact );

		if ( $stage_id <= 0 ) {
			$stages = \Karasuno\ProjectManager\Domain\Board\Models\Stage::query()
				->where( 'board_id', $board_id )
				->orderBy( 'position', 'asc' )
				->get();
			if ( $stages->isNotEmpty() ) {
				$stage_id = (int) $stages->first()->id;
			}
		}

		if ( $stage_id <= 0 ) {
			return;
		}

		$task              = new \Karasuno\ProjectManager\Domain\Task\Models\Task();
		$task->board_id    = $board_id;
		$task->stage_id    = $stage_id;
		$task->title       = $title;
		$task->description = $desc;
		$task->position    = 0;
		$task->save();
	}

	/**
	 * Retrieve boards options.
	 *
	 * @return array
	 */
	protected function getBoardsOptions(): array {
		$boards  = \Karasuno\ProjectManager\Domain\Board\Models\Board::query()->get();
		$options = [];
		foreach ( $boards as $board ) {
			$options[] = [
				'key'   => (string) $board->id,
				'value' => $board->name,
			];
		}
		return $options;
	}

	/**
	 * Parse contact placeholders.
	 *
	 * @param string $text    Text format.
	 * @param mixed  $contact Contact details.
	 * @return string
	 */
	protected function parsePlaceholders( string $text, $contact ): string {
		$replacements = [
			'{{contact.first_name}}' => $contact->first_name ?? '',
			'{{contact.last_name}}'  => $contact->last_name ?? '',
			'{{contact.email}}'      => $contact->email ?? '',
			'{{contact.phone}}'      => $contact->phone ?? '',
		];
		return str_replace( array_keys( $replacements ), array_values( $replacements ), $text );
	}
}
