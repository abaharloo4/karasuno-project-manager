<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class TimeLog
 *
 * TimeLog model mapping to kpm_time_logs database table.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Models
 */
class TimeLog extends Model {
	/**
	 * Table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_time_logs';

	/**
	 * Disable timestamps.
	 *
	 * @var bool
	 */
	public bool $timestamps = false;
}
