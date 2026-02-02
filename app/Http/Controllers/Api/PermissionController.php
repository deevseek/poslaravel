<?php

namespace App\Http\Controllers\Api;

use App\Models\Permission;

class PermissionController extends BaseApiResourceController
{
    protected string $model = Permission::class;

    protected array $searchable = ['name', 'slug'];
}
