<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Board\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class Folder
 *
 * Folder model mapping to kpm_folders database table.
 *
 * @package Karasuno\ProjectManager\Domain\Board\Models
 */
class Folder extends Model {
	/**
	 * Table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_folders';

	/**
	 * Disable timestamps.
	 *
	 * @var bool
	 */
	public bool $timestamps = false;
}
