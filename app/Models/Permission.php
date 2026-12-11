<?php

namespace App\Models;

use App\Traits\ApiTrait;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission implements PermissionContract
{
    use ApiTrait;

    /** @var array<string> */
    protected $allowIncluded = ['roles', 'users'];

    /** @var array<string> */
    protected $allowFilter = ['id', 'name', 'guard_name'];

    /** @var array<string> */
    protected $allowSort = ['id', 'name', 'guard_name', 'created_at'];
}
