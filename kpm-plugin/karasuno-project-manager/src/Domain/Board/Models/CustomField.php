<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Board\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class CustomField
 *
 * Custom field definition model mapping to kpm_custom_fields table.
 *
 * @package Karasuno\ProjectManager\Domain\Board\Models
 */
class CustomField extends Model {
	/**
	 * Table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_custom_fields';

	/**
	 * Disable timestamps.
	 *
	 * @var bool
	 */
	public bool $timestamps = false;
}
