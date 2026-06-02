<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePartLoanItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_part_loan_id', 'product_id', 'qty', 'cost_price', 'charge_price', 'subtotal_cost', 'subtotal_charge', 'note',
    ];

    protected $casts = [
        'qty' => 'integer', 'cost_price' => 'decimal:2', 'charge_price' => 'decimal:2', 'subtotal_cost' => 'decimal:2', 'subtotal_charge' => 'decimal:2',
    ];

    public function employeePartLoan(): BelongsTo { return $this->belongsTo(EmployeePartLoan::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
