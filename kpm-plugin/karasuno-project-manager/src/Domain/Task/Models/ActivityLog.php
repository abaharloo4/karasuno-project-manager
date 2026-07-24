<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class ActivityLog
 *
 * ActivityLog domain model mapping to kpm_activity_log database table.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Models
 */
class ActivityLog extends Model {
	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_activity_log';

	/**
	 * Disable default ORM dual timestamps (manually managed single created_at field).
	 *
	 * @var bool
	 */
	public bool $timestamps = false;
}
