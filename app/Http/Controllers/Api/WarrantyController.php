<?php

namespace App\Http\Controllers\Api;

use App\Models\Warranty;

class WarrantyController extends BaseApiResourceController
{
    protected string $model = Warranty::class;

    protected array $searchable = ['customer_name', 'status'];
}
