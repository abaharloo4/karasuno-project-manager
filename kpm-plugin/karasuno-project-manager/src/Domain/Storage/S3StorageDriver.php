<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Class S3StorageDriver
 *
 * Simulates uploads to Amazon S3 / Cloudflare R2 using configured options.
 *
 * @package Karasuno\ProjectManager\Domain\Storage
 */
class S3StorageDriver implements StorageDriverInterface {
	/**
	 * Configuration array (bucket, key, secret, region, endpoint).
	 *
	 * @var array
	 */
	protected array $config;

	/**
	 * Constructor.
	 *
	 * @param array $config Options map.
	 */
	public function __construct( array $config = [] ) {
		$this->config = $config;
	}

	/**
	 * Upload file to simulated S3 path.
	 *
	 * @param array $file File.
	 * @return array
	 */
	public function uploadFile( array $file ): array {
		if ( empty( $this->config['bucket'] ) ) {
			$local = new LocalStorageDriver();
			return $local->uploadFile( $file );
		}

		$filename = sanitize_file_name( $file['name'] );
		$s3_url   = sprintf(
			'https://%s.%s.amazonaws.com/%s',
			$this->config['bucket'],
			$this->config['region'] ?? 'us-east-1',
			$filename
		);

		return [
			'path' => 's3://' . $this->config['bucket'] . '/' . $filename,
			'url'  => $s3_url,
		];
	}

	/**
	 * Delete file.
	 *
	 * @param string $file_path File path.
	 * @return bool
	 */
	public function deleteFile( string $file_path ): bool {
		return true;
	}
}
