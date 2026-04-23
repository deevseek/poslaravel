<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintOrder extends Model
{
    use HasFactory;

    public const STATUSES = ['draft', 'design', 'production', 'printing', 'finishing', 'completed', 'cancelled'];
    public const PRODUCTION_STATUSES = ['menunggu', 'dikerjakan', 'selesai'];
    public const LEGACY_PRODUCTION_STATUS_MAP = [
        'draft' => 'menunggu',
        'menunggu_file' => 'menunggu',
        'menunggu_acc' => 'menunggu',
        'design' => 'menunggu',
        'diproses' => 'dikerjakan',
        'finishing' => 'dikerjakan',
        'completed' => 'selesai',
    ];
    public const PAYMENT_STATUSES = ['belum_bayar', 'dp', 'lunas', 'piutang'];

    protected $fillable = [
        'order_number', 'code', 'customer_id', 'product_id', 'order_date', 'deadline', 'notes', 'additional_notes',
        'width', 'height', 'unit', 'qty', 'material_id', 'ink_profile_id', 'status',
        'subtotal', 'discount', 'shipping_cost', 'tax', 'design_cost', 'extra_cost', 'revision_cost', 'total', 'dp_amount', 'paid_amount', 'remaining_amount',
        'payment_status', 'production_status', 'delivery_status', 'created_by',
        'total_area', 'total_material_usage', 'estimated_ink_usage',
        'material_cost', 'ink_cost', 'inventory_cost', 'finishing_cost', 'operator_cost',
        'production_cost', 'selling_price', 'profit', 'items_per_sheet',
    ];

    protected $casts = [
        'order_date' => 'date',
        'deadline' => 'date',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'qty' => 'integer',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'tax' => 'decimal:2',
        'design_cost' => 'decimal:2',
        'extra_cost' => 'decimal:2',
        'revision_cost' => 'decimal:2',
        'total' => 'decimal:2',
        'dp_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'total_area' => 'decimal:4',
        'total_material_usage' => 'decimal:4',
        'estimated_ink_usage' => 'decimal:4',
        'material_cost' => 'decimal:2',
        'ink_cost' => 'decimal:2',
        'inventory_cost' => 'decimal:2',
        'finishing_cost' => 'decimal:2',
        'operator_cost' => 'decimal:2',
        'production_cost' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'profit' => 'decimal:2',
    ];

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function product(): BelongsTo { return $this->belongsTo(PrintProduct::class, 'product_id'); }
    public function material(): BelongsTo { return $this->belongsTo(PrintMaterial::class, 'material_id'); }
    public function inkProfile(): BelongsTo { return $this->belongsTo(InkProfile::class, 'ink_profile_id'); }
    public function components(): HasMany { return $this->hasMany(PrintOrderComponent::class, 'print_order_id'); }
    public function items(): HasMany { return $this->hasMany(PrintOrderItem::class, 'print_order_id'); }
    public function payments(): HasMany { return $this->hasMany(PrintPayment::class, 'print_order_id')->latest('payment_date'); }
    public function files(): HasMany { return $this->hasMany(PrintFile::class, 'print_order_id')->latest(); }
    public function statusLogs(): HasMany { return $this->hasMany(PrintStatusLog::class, 'print_order_id')->latest(); }

    public static function normalizeProductionStatus(?string $status): string
    {
        if (in_array($status, self::PRODUCTION_STATUSES, true)) {
            return $status;
        }

        return self::LEGACY_PRODUCTION_STATUS_MAP[$status ?? ''] ?? 'menunggu';
    }

    public function getProductionStatusAttribute(?string $value): string
    {
        return self::normalizeProductionStatus($value);
    }
}
