<?php

namespace App\Http\Controllers\Api;

use App\Models\Transaction;

class TransactionController extends BaseApiResourceController
{
    protected string $model = Transaction::class;

    protected array $searchable = ['invoice_number', 'customer_id', 'status'];
}
