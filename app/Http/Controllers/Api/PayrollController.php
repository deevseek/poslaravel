<?php

namespace App\Http\Controllers\Api;

use App\Models\Payroll;

class PayrollController extends BaseApiResourceController
{
    protected string $model = Payroll::class;

    protected array $searchable = ['employee_id', 'status'];
}
