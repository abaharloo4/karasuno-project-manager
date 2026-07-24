<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Team\Services;

use Karasuno\ProjectManager\Domain\Team\Models\Notification;

defined( 'ABSPATH' ) || exit;

/**
 * Class NotificationService
 *
 * Handles creation of user alerts and dispatches emails via wp_mail().
 *
 * @package Karasuno\ProjectManager\Domain\Team\Services
 */
class NotificationService {
	/**
	 * Create and persist a new notification, then dispatch email.
	 *
	 * @param int    $user_id   Target user WP User ID.
	 * @param int    $sender_id Sender user WP User ID.
	 * @param string $type      Notification type.
	 * @param array  $details   Associated metadata mapping.
	 * @return Notification
	 */
	public function createNotification( int $user_id, int $sender_id, string $type, array $details ): Notification {
		$notification = new Notification();
		$notification->fill( [
			'user_id'    => $user_id,
			'sender_id'  => $sender_id,
			'type'       => sanitize_text_field( $type ),
			'details'    => maybe_serialize( $details ),
			'is_read'    => 0,
			'created_at' => current_time( 'mysql' ),
		] );

		$notification->save();

		$this->sendEmailNotification( $user_id, $sender_id, $type, $details );

		do_action( 'karasuno/notification_created', $notification );

		return $notification;
	}

	/**
	 * Send notification email via wp_mail.
	 *
	 * @param int    $user_id   Target user ID.
	 * @param int    $sender_id Sender user ID.
	 * @param string $type      Notification type key.
	 * @param array  $details   Details mapping.
	 * @return void
	 */
	protected function sendEmailNotification( int $user_id, int $sender_id, string $type, array $details ): void {
		$recipient = get_userdata( $user_id );
		$sender    = get_userdata( $sender_id );

		if ( ! $recipient || ! $sender ) {
			return;
		}

		$to      = $recipient->user_email;
		$subject = sprintf( __( '[Karasuno PM] New Notification: %s', 'karasuno-project-manager' ), $type );

		$message = sprintf(
			__( "Hello %1\$s,\n\nYou have a new notification on Karasuno Project Manager:\n\n%2\$s\n\nBest Regards,\nKarasuno Team", 'karasuno-project-manager' ),
			$recipient->display_name,
			$details['message'] ?? ''
		);

		wp_mail( $to, $subject, $message );
	}
}
