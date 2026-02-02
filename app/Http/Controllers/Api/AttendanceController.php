<?php

namespace App\Http\Controllers\Api;

use App\Models\Attendance;

class AttendanceController extends BaseApiResourceController
{
    protected string $model = Attendance::class;

    protected array $searchable = ['employee_id', 'attendance_date', 'status', 'method'];
}
