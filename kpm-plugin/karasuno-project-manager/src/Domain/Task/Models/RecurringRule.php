<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class RecurringRule
 *
 * RecurringRule domain model mapping to kpm_recurring_rules database table.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Models
 */
class RecurringRule extends Model {
	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_recurring_rules';

	/**
	 * Disable default ORM dual timestamps.
	 *
	 * @var bool
	 */
	public bool $timestamps = false;
}
