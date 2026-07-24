<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Team\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class Notification
 *
 * Notification domain model mapping to kpm_notifications database table.
 *
 * @package Karasuno\ProjectManager\Domain\Team\Models
 */
class Notification extends Model {
	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_notifications';

	/**
	 * Disable default ORM dual timestamps (manually managed single created_at field).
	 *
	 * @var bool
	 */
	public bool $timestamps = false;
}
