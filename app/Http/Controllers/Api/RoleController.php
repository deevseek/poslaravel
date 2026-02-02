<?php

namespace App\Http\Controllers\Api;

use App\Models\Role;

class RoleController extends BaseApiResourceController
{
    protected string $model = Role::class;

    protected array $searchable = ['name', 'slug'];
}
