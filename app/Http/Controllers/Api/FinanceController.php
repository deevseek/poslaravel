<?php

namespace App\Http\Controllers\Api;

use App\Models\Finance;

class FinanceController extends BaseApiResourceController
{
    protected string $model = Finance::class;

    protected array $searchable = ['type', 'description'];
}
