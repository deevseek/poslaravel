<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VoucherRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $voucherId = $this->route('voucher')?->id;

        return [
            'kode_voucher' => ['required', 'string', 'max:100', Rule::unique('vouchers', 'kode_voucher')->ignore($voucherId)],
            'nama_voucher' => ['required', 'string', 'max:255'],
            'paket_id' => ['nullable', 'exists:subscription_plans,id'],
            'durasi_gratis_bulan' => ['required', 'integer', 'min:1'],
            'kuota_penggunaan' => ['required', 'integer', 'min:1'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_berakhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'is_active' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string'],
        ];
    }
}
