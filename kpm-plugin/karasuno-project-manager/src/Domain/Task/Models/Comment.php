<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class Comment
 *
 * Comment domain model mapping to kpm_comments database table.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Models
 */
class Comment extends Model {
	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_comments';
}
