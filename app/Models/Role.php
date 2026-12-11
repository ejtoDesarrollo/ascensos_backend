<?php

namespace App\Models;

use App\Traits\ApiTrait;
use Spatie\Permission\Contracts\Role as RoleContract;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole implements RoleContract
{
    use ApiTrait;

    /** @var array<string> */
    protected $allowIncluded = ['permissions', 'users'];

    /** @var array<string> */
    protected $allowFilter = ['id', 'name', 'guard_name'];

    /** @var array<string> */
    protected $allowSort = ['id', 'name', 'guard_name', 'created_at'];
}
