<?php

namespace App\Http\Controllers\Api;

use App\Models\StockMovement;

class StockMovementController extends BaseApiResourceController
{
    protected string $model = StockMovement::class;

    protected array $searchable = ['reference', 'type'];
}
