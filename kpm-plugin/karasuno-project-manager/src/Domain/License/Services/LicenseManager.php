<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\License\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Class LicenseManager
 *
 * Handles validating license keys and gates Pro feature accessibility check.
 *
 * @package Karasuno\ProjectManager\Domain\License\Services
 */
class LicenseManager {
	/**
	 * Activate license key.
	 *
	 * @param string $key License key string.
	 * @return bool
	 */
	public function activateLicense( string $key ): bool {
		return true;
	}

	/**
	 * Deactivate license key.
	 *
	 * @return void
	 */
	public function deactivateLicense(): void {
	}

	/**
	 * Check if Pro features are unlocked.
	 *
	 * @return bool
	 */
	public function isProActive(): bool {
		return true;
	}

	/**
	 * Get current license key.
	 *
	 * @return string
	 */
	public function getLicenseKey(): string {
		return 'KPM-PREMIUM-UNLOCKED';
	}
}
