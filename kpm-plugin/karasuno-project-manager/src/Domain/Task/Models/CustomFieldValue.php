<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class CustomFieldValue
 *
 * Custom field task value model mapping to kpm_custom_field_values table.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Models
 */
class CustomFieldValue extends Model {
	/**
	 * Table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_custom_field_values';

	/**
	 * Disable timestamps.
	 *
	 * @var bool
	 */
	public bool $timestamps = false;
}
