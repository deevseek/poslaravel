<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;

class VoucherUsage extends Model
{
    protected $fillable = ['voucher_id','tenant_id','tenant_registration_id','paket_id','user_id','tanggal_digunakan','durasi_gratis_bulan','nominal_diskon','status_pembayaran'];
    protected $casts = ['tanggal_digunakan' => 'datetime', 'nominal_diskon' => 'decimal:2'];
    public function getConnectionName(){ return config('tenancy.central_connection', 'mysql'); }
}
