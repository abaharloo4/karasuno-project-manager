<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Interface StorageDriverInterface
 *
 * Defines contract for file storage adapters (Local, Amazon S3, Cloudflare R2).
 *
 * @package Karasuno\ProjectManager\Domain\Storage
 */
interface StorageDriverInterface {
	/**
	 * Upload a file to storage.
	 *
	 * @param array $file $_FILES element array.
	 * @return array [ 'path' => string, 'url' => string ]
	 */
	public function uploadFile( array $file ): array;

	/**
	 * Delete file from storage.
	 *
	 * @param string $file_path Absolute or relative target file path.
	 * @return bool
	 */
	public function deleteFile( string $file_path ): bool;
}
