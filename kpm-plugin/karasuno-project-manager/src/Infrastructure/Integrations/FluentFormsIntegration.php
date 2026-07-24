<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class FluentFormsIntegration
 *
 * Integrates Karasuno with Fluent Forms to create tasks from form submissions.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Integrations
 */
class FluentFormsIntegration {
	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'fluentform_form_settings_menu', [ $this, 'addSettingsTab' ], 10, 2 );
		add_action( 'fluentform_render_setting_kpm_integration', [ $this, 'renderSettingsPage' ] );
		add_action( 'fluentform_save_form_settings_kpm_integration', [ $this, 'saveSettings' ] );
		add_action( 'fluentform/submission_inserted', [ $this, 'handleSubmission' ], 10, 3 );
	}

	/**
	 * Add Settings Tab in Fluent Forms.
	 *
	 * @param array $menu    Menu items.
	 * @param int   $form_id Form ID.
	 * @return array
	 */
	public function addSettingsTab( array $menu, int $form_id ): array {
		$menu['kpm_integration'] = [
			'title' => __( 'Karasuno Task Mapper', 'karasuno-project-manager' ),
			'path'  => 'settings?kpm_integration',
		];
		return $menu;
	}

	/**
	 * Render settings page.
	 *
	 * @param mixed $form Form object.
	 * @return void
	 */
	public function renderSettingsPage( $form ): void {
		$form_id  = (int) $form->id;
		$settings = get_option( "kpm_fluentform_settings_{$form_id}", [] );

		$boards = \Karasuno\ProjectManager\Domain\Board\Models\Board::query()->get();
		$stages = [];

		$board_id = (int) ( $settings['board_id'] ?? 0 );
		if ( $board_id > 0 ) {
			$stages = \Karasuno\ProjectManager\Domain\Board\Models\Stage::query()
				->where( 'board_id', $board_id )
				->orderBy( 'position', 'asc' )
				->get();
		}

		// Get form fields
		$fields      = [];
		$form_fields = json_decode( $form->form_fields, true );
		if ( isset( $form_fields['fields'] ) ) {
			foreach ( $form_fields['fields'] as $field ) {
				if ( isset( $field['attributes']['name'] ) ) {
					$fields[ $field['attributes']['name'] ] = $field['settings']['label'] ?? $field['attributes']['name'];
				}
			}
		}

		?>
		<div class="fluentform-settings-wrapper" style="padding: 20px; background: #fff; border: 1px solid #ccd0d4; border-radius: 8px;">
			<h3><?php esc_html_e( 'Karasuno PM Task Mapper Settings', 'karasuno-project-manager' ); ?></h3>
			<p style="color: #666; margin-bottom: 20px;"><?php esc_html_e( 'Configure automated task creation in Karasuno Project Manager upon form submissions.', 'karasuno-project-manager' ); ?></p>

			<form action="" method="POST" style="max-width: 600px;">
				<?php wp_nonce_field( 'kpm_fluentform_save', 'kpm_nonce' ); ?>
				<input type="hidden" name="kpm_integration_save" value="1" />

				<table class="form-table" style="width: 100%;">
					<tr style="margin-bottom: 15px; display: block;">
						<th style="width: 200px; display: inline-block; font-weight: bold;"><?php esc_html_e( 'Target Board', 'karasuno-project-manager' ); ?></th>
						<td style="display: inline-block; width: calc(100% - 220px);">
							<select name="board_id" style="width: 100%; max-width: 350px;">
								<option value=""><?php esc_html_e( 'Select Board', 'karasuno-project-manager' ); ?></option>
								<?php foreach ( $boards as $board ) : ?>
									<option value="<?php echo (int) $board->id; ?>" <?php selected( $board_id, (int) $board->id ); ?>>
										<?php echo esc_html( $board->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>

					<tr style="margin-bottom: 15px; display: block;">
						<th style="width: 200px; display: inline-block; font-weight: bold;"><?php esc_html_e( 'Target Stage', 'karasuno-project-manager' ); ?></th>
						<td style="display: inline-block; width: calc(100% - 220px);">
							<select name="stage_id" style="width: 100%; max-width: 350px;">
								<option value=""><?php esc_html_e( 'Select Stage (Default)', 'karasuno-project-manager' ); ?></option>
								<?php foreach ( $stages as $stage ) : ?>
									<option value="<?php echo (int) $stage->id; ?>" <?php selected( $settings['stage_id'] ?? 0, (int) $stage->id ); ?>>
										<?php echo esc_html( $stage->title ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>

					<tr style="margin-bottom: 15px; display: block;">
						<th style="width: 200px; display: inline-block; font-weight: bold;"><?php esc_html_e( 'Task Title Field', 'karasuno-project-manager' ); ?></th>
						<td style="display: inline-block; width: calc(100% - 220px);">
							<select name="title_field" style="width: 100%; max-width: 350px;">
								<option value=""><?php esc_html_e( 'Static or Select Field', 'karasuno-project-manager' ); ?></option>
								<?php foreach ( $fields as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['title_field'] ?? '', $key ); ?>>
										<?php echo esc_html( $label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>

					<tr style="margin-bottom: 15px; display: block;">
						<th style="width: 200px; display: inline-block; font-weight: bold;"><?php esc_html_e( 'Task Description Field', 'karasuno-project-manager' ); ?></th>
						<td style="display: inline-block; width: calc(100% - 220px);">
							<select name="desc_field" style="width: 100%; max-width: 350px;">
								<option value=""><?php esc_html_e( 'Select Description Field', 'karasuno-project-manager' ); ?></option>
								<?php foreach ( $fields as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['desc_field'] ?? '', $key ); ?>>
										<?php echo esc_html( $label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</table>

				<p class="submit" style="margin-top: 20px;">
					<input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Settings', 'karasuno-project-manager' ); ?>" />
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Save form settings.
	 *
	 * @param int $form_id Form ID.
	 * @return void
	 */
	public function saveSettings( int $form_id ): void {
		if ( ! isset( $_POST['kpm_integration_save'] ) ) {
			return;
		}

		check_admin_referer( 'kpm_fluentform_save', 'kpm_nonce' );

		$settings = [
			'board_id'    => (int) ( $_POST['board_id'] ?? 0 ),
			'stage_id'    => (int) ( $_POST['stage_id'] ?? 0 ),
			'title_field' => sanitize_text_field( $_POST['title_field'] ?? '' ),
			'desc_field'  => sanitize_text_field( $_POST['desc_field'] ?? '' ),
		];

		update_option( "kpm_fluentform_settings_{$form_id}", $settings );
	}

	/**
	 * Handle form submission.
	 *
	 * @param int   $entry_id  Entry ID.
	 * @param array $form_data Form Data.
	 * @param mixed $form      Form Object.
	 * @return void
	 */
	public function handleSubmission( int $entry_id, array $form_data, $form ): void {
		$form_id  = (int) $form->id;
		$settings = get_option( "kpm_fluentform_settings_{$form_id}", [] );

		$board_id = (int) ( $settings['board_id'] ?? 0 );
		$stage_id = (int) ( $settings['stage_id'] ?? 0 );

		if ( $board_id <= 0 ) {
			return;
		}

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

		// Resolve mapped fields
		$title_key = $settings['title_field'] ?? '';
		$desc_key  = $settings['desc_field'] ?? '';

		$title = ! empty( $title_key ) && isset( $form_data[ $title_key ] ) ? $form_data[ $title_key ] : 'Form Submission #' . $entry_id;
		$desc  = ! empty( $desc_key ) && isset( $form_data[ $desc_key ] ) ? $form_data[ $desc_key ] : '';

		// Create the task
		$task              = new \Karasuno\ProjectManager\Domain\Task\Models\Task();
		$task->board_id    = $board_id;
		$task->stage_id    = $stage_id;
		$task->title       = sanitize_text_field( (string) $title );
		$task->description = sanitize_textarea_field( (string) $desc );
		$task->position    = 0;
		$task->save();
	}
}
