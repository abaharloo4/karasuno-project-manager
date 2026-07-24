<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class TaskMember
 *
 * TaskMember domain model mapping to kpm_task_members database table. Links assignees and watchers to tasks.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Models
 */
class TaskMember extends Model {
	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_task_members';
}
