<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    protected $fillable = ['kode_voucher','nama_voucher','paket_id','durasi_gratis_bulan','kuota_penggunaan','jumlah_terpakai','tanggal_mulai','tanggal_berakhir','is_active','catatan'];

    protected $casts = ['tanggal_mulai' => 'date', 'tanggal_berakhir' => 'date', 'is_active' => 'boolean'];

    public function getConnectionName(){ return config('tenancy.central_connection', 'mysql'); }
    public function paket(): BelongsTo { return $this->belongsTo(SubscriptionPlan::class, 'paket_id'); }
    public function usages(): HasMany { return $this->hasMany(VoucherUsage::class); }
}
