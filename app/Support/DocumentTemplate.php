<?php

namespace App\Support;

class DocumentTemplate
{
    public static function render(string $template, array $variables): string
    {
        $replacements = [];

        foreach ($variables as $key => $value) {
            $replacements['{{'.$key.'}}'] = (string) $value;
        }

        return strtr($template, $replacements);
    }


    public static function bankAccountsHtml(array $bankAccounts): string
    {
        if ($bankAccounts === []) {
            return '';
        }

        return collect($bankAccounts)
            ->map(fn ($bankAccount) => '<div>Rekening: '.e((string) $bankAccount).'</div>')
            ->implode("\n");
    }

    public static function defaultPosInvoiceTemplate(): string
    {
        return <<<'HTML'
<div style="font-family:'Courier New',monospace;font-size:13px;line-height:1.45;color:#111;">
  <div style="text-align:center;">
    <h2 style="margin:0;font-size:18px;letter-spacing:0.5px;">{{store_name}}</h2>
    <div>{{store_address}}</div>
    <div>Telp: {{store_phone}}</div>
    {{store_bank_accounts}}
    {{store_npwp}}
  </div>

  <div style="margin:8px 0;border-top:2px solid #111;"></div>
  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <h3 style="margin:8px 0 6px;font-size:15px;">INVOICE #{{invoice_number}}</h3>
  <div>Tanggal: {{invoice_date}}</div>
  <div>Customer: {{customer_name}}</div>
  <div>Metode: {{payment_method}}</div>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <table style="width:100%;border-collapse:collapse;" border="1" cellpadding="6">
    <thead>
      <tr>
        <th style="border:1px solid #111;">Qty</th>
        <th style="border:1px solid #111;">Deskripsi</th>
        <th style="border:1px solid #111;">Total</th>
      </tr>
    </thead>
    <tbody>{{items_table}}</tbody>
  </table>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <div style="text-align:right;">Subtotal: Rp {{subtotal}}</div>
  <div style="text-align:right;">Diskon: Rp {{discount}}</div>
  <div style="text-align:right;">PPN: Rp {{tax_amount}}</div>
  <div style="text-align:right;">Ongkir: Rp {{shipping_cost}}</div>
  <div style="text-align:right;font-size:15px;font-weight:700;">TOTAL: Rp {{total}}</div>
  <div style="text-align:right;">Bayar: Rp {{paid_amount}}</div>
  <div style="text-align:right;">Sisa Piutang: Rp {{remaining_amount}}</div>
  <div style="text-align:right;">Kembali: Rp {{change_amount}}</div>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>
  <div style="margin:8px 0;border-top:2px solid #111;"></div>

  <div style="text-align:center;">Terima kasih telah berbelanja.</div>
</div>
HTML;
    }

    public static function defaultServiceInvoiceTemplate(): string
    {
        return <<<'HTML'
<div style="font-family:'Courier New',monospace;font-size:13px;line-height:1.45;color:#111;">
  <div style="text-align:center;">
    <h2 style="margin:0;font-size:18px;letter-spacing:0.5px;">{{store_name}}</h2>
    <div>{{store_address}}</div>
    <div>Telp: {{store_phone}}</div>
    {{store_bank_accounts}}
    {{store_npwp}}
  </div>

  <div style="margin:8px 0;border-top:2px solid #111;"></div>
  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <h3 style="margin:8px 0 6px;font-size:15px;">INVOICE SERVICE #{{invoice_number}}</h3>
  <div>No Service: {{service_number}}</div>
  <div>Tanggal: {{invoice_date}}</div>
  <div>Customer: {{customer_name}}</div>
  <div>Perangkat: {{service_device}}</div>
  <div>Metode: {{payment_method}}</div>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <table style="width:100%;border-collapse:collapse;" border="1" cellpadding="6">
    <thead>
      <tr>
        <th style="border:1px solid #111;">Qty</th>
        <th style="border:1px solid #111;">Deskripsi</th>
        <th style="border:1px solid #111;">Total</th>
      </tr>
    </thead>
    <tbody>{{items_table}}</tbody>
  </table>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <div>Diagnosa: {{diagnosis}}</div>
  <div>Catatan: {{notes}}</div>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <div style="text-align:right;">Subtotal: Rp {{subtotal}}</div>
  <div style="text-align:right;">Diskon: Rp {{discount}}</div>
  <div style="text-align:right;">PPN: Rp {{tax_amount}}</div>
  <div style="text-align:right;font-size:15px;font-weight:700;">TOTAL: Rp {{total}}</div>
  <div style="text-align:right;">Bayar: Rp {{paid_amount}}</div>
  <div style="text-align:right;">Kembali: Rp {{change_amount}}</div>

  <div style="margin-top:8px;">Perangkat: {{service_device}}</div>
  <div>Model/Seri: {{service_model_serial}}</div>
  <div>Teknisi: {{technician_name}}</div>
  <div style="margin-top:8px;">Garansi: {{warranty_text}}</div>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>
  <div style="margin:8px 0;border-top:2px solid #111;"></div>
</div>
HTML;
    }

    public static function defaultServiceReceiptTemplate(): string
    {
        return <<<'HTML'
<div style="font-family:'Courier New',monospace;font-size:13px;line-height:1.45;color:#111;">
  <div style="text-align:center;">
    <h2 style="margin:0;font-size:18px;letter-spacing:0.5px;">{{store_name}}</h2>
    <div>{{store_address}}</div>
    <div>Telp: {{store_phone}}</div>
  </div>

  <div style="margin:8px 0;border-top:2px solid #111;"></div>
  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <h3 style="margin:8px 0 6px;font-size:15px;">TANDA TERIMA SERVICE</h3>
  <div>No Service: {{service_number}}</div>
  <div>Tanggal: {{service_date}}</div>
  <div>Customer: {{customer_name}}</div>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <table style="width:100%;border-collapse:collapse;" border="1" cellpadding="6">
    <tr><td style="border:1px solid #111;">Barang</td><td style="border:1px solid #111;">{{service_device}}</td></tr>
    <tr><td style="border:1px solid #111;">Model</td><td style="border:1px solid #111;">{{service_model}}</td></tr>
    <tr><td style="border:1px solid #111;">Teknisi</td><td style="border:1px solid #111;">{{technician_name}}</td></tr>
    <tr><td style="border:1px solid #111;">SN</td><td style="border:1px solid #111;">{{serial_number}}</td></tr>
    <tr><td style="border:1px solid #111;">Keluhan</td><td style="border:1px solid #111;">{{complaint}}</td></tr>
    <tr><td style="border:1px solid #111;">Aksesoris</td><td style="border:1px solid #111;">{{accessories}}</td></tr>
    <tr><td style="border:1px solid #111;">Uang Muka</td><td style="border:1px solid #111;">Rp {{deposit}}</td></tr>
  </table>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;">
    <div style="text-align:center;">
      <div>Cek status: {{progress_url}}</div>
      <div style="display:inline-block;text-align:center;margin-top:8px;">
        <img src="{{progress_qr_url}}" style="width:120px;height:120px;display:block;" alt="QR Status Service">
        <div style="font-size:11px;margin-top:4px;width:120px;line-height:1.1;">Status</div>
      </div>
    </div>
    <div style="text-align:center;">
      <div>Scan pengambilan barang: {{service_url}}</div>
      <div style="display:inline-block;text-align:center;margin-top:8px;">
        <img src="{{service_qr_url}}" style="width:120px;height:120px;display:block;" alt="QR Scan Pengambilan Barang">
        <div style="font-size:11px;margin-top:4px;width:120px;line-height:1.1;">Scan Pengambilan Barang</div>
      </div>
    </div>
  </div>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>

  <div><strong>Syarat & Ketentuan:</strong></div>
  <div>{{receipt_terms}}</div>

  <div style="margin:8px 0;border-top:1px dashed #111;"></div>
  <div style="margin:8px 0;border-top:2px solid #111;"></div>
</div>
HTML;
    }
}
