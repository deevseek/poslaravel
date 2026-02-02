<?php

namespace App\Http\Controllers\Api;

use App\Models\WarrantyClaim;

class WarrantyClaimController extends BaseApiResourceController
{
    protected string $model = WarrantyClaim::class;

    protected array $searchable = ['warranty_id', 'status'];
}
