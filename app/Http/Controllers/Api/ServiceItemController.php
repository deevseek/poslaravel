<?php

namespace App\Http\Controllers\Api;

use App\Models\ServiceItem;

class ServiceItemController extends BaseApiResourceController
{
    protected string $model = ServiceItem::class;

    protected array $searchable = ['service_id', 'product_id'];
}
