<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Class LocalStorageDriver
 *
 * Handles file uploads to local WordPress uploads directory.
 *
 * @package Karasuno\ProjectManager\Domain\Storage
 */
class LocalStorageDriver implements StorageDriverInterface {
	/**
	 * Upload file locally.
	 *
	 * @param array $file $_FILES element.
	 * @return array
	 * @throws \Exception On failure.
	 */
	public function uploadFile( array $file ): array {
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$upload_overrides = [ 'test_form' => false ];
		$movefile         = wp_handle_upload( $file, $upload_overrides );

		if ( $movefile && ! isset( $movefile['error'] ) ) {
			return [
				'path' => $movefile['file'],
				'url'  => $movefile['url'],
			];
		}

		throw new \Exception( $movefile['error'] ?? 'Upload failed.' );
	}

	/**
	 * Delete file locally.
	 *
	 * @param string $file_path File path.
	 * @return bool
	 */
	public function deleteFile( string $file_path ): bool {
		if ( file_exists( $file_path ) ) {
			return unlink( $file_path );
		}
		return false;
	}
}
