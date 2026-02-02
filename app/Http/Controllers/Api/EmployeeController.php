<?php

namespace App\Http\Controllers\Api;

use App\Models\Employee;

class EmployeeController extends BaseApiResourceController
{
    protected string $model = Employee::class;

    protected array $searchable = ['name', 'email', 'phone'];
}
