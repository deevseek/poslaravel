<?php

namespace App\Http\Controllers\Api;

use App\Models\TransactionItem;

class TransactionItemController extends BaseApiResourceController
{
    protected string $model = TransactionItem::class;

    protected array $searchable = ['transaction_id', 'product_id'];
}
