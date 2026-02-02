<?php

namespace App\Http\Controllers\Api;

use App\Models\ServiceLog;

class ServiceLogController extends BaseApiResourceController
{
    protected string $model = ServiceLog::class;

    protected array $searchable = ['service_id', 'status'];
}
