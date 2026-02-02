<?php

namespace App\Http\Controllers\Api;

use App\Models\User;

class UserController extends BaseApiResourceController
{
    protected string $model = User::class;

    protected array $searchable = ['name', 'email'];
}
