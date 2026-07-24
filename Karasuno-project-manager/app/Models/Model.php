<?php declare(strict_types=1);
namespace KarasunoProjectManager\App\Models;

use KarasunoProjectManager\Framework\Database\Orm\Model as BaseModel;
class Model extends BaseModel
{
    protected $guarded = ['id', 'ID'];

}
