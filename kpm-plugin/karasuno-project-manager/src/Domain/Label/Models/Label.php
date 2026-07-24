<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Label\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class Label
 *
 * Label domain model mapping to kpm_labels database table.
 *
 * @package Karasuno\ProjectManager\Domain\Label\Models
 */
class Label extends Model {
	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_labels';
}
