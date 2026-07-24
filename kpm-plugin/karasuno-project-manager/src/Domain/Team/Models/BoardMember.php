<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Team\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;

defined( 'ABSPATH' ) || exit;

/**
 * Class BoardMember
 *
 * BoardMember domain model mapping to kpm_board_members database table. Links users to boards with roles.
 *
 * @package Karasuno\ProjectManager\Domain\Team\Models
 */
class BoardMember extends Model {
	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_board_members';
}
