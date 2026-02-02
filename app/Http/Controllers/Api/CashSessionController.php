<?php

namespace App\Http\Controllers\Api;

use App\Models\CashSession;

class CashSessionController extends BaseApiResourceController
{
    protected string $model = CashSession::class;

    protected array $searchable = ['status', 'opened_by', 'closed_by'];
}
