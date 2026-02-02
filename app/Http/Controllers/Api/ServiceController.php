<?php

namespace App\Http\Controllers\Api;

use App\Models\Service;

class ServiceController extends BaseApiResourceController
{
    protected string $model = Service::class;

    protected array $searchable = ['customer_name', 'status', 'service_type'];
}
