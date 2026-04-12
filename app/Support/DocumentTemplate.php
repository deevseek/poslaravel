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

    public static function defaultPosInvoiceTemplate(): string
    {
        return <<<'HTML'
<div style="font-family: Arial, sans-serif; font-size: 14px;">
  <h2 style="margin:0;">{{store_name}}</h2>
  <div>{{store_address}}</div>
  <div>Telp: {{store_phone}}</div>
  <hr>
  <h3 style="margin:10px 0 6px;">INVOICE #{{invoice_number}}</h3>
  <div>Tanggal: {{invoice_date}}</div>
  <div>Customer: {{customer_name}}</div>
  <div>Metode: {{payment_method}}</div>
  <br>
  <table style="width:100%; border-collapse: collapse;" border="1" cellpadding="6">
    <thead>
      <tr><th>Qty</th><th>Deskripsi</th><th>Total</th></tr>
    </thead>
    <tbody>{{items_table}}</tbody>
  </table>
  <br>
  <div style="text-align:right;">Subtotal: Rp {{subtotal}}</div>
  <div style="text-align:right;">Diskon: Rp {{discount}}</div>
  <div style="text-align:right;">PPN: Rp {{tax_amount}}</div>
  <div style="text-align:right; font-size: 16px; font-weight: 700;">TOTAL: Rp {{total}}</div>
  <div style="text-align:right;">Bayar: Rp {{paid_amount}}</div>
  <div style="text-align:right;">Kembali: Rp {{change_amount}}</div>
  <br>
  <div style="text-align:center;">Terima kasih telah berbelanja.</div>
</div>
HTML;
    }

    public static function defaultServiceInvoiceTemplate(): string
    {
        return <<<'HTML'
<div style="font-family: Arial, sans-serif; font-size: 14px;">
  <h2 style="margin:0;">{{store_name}}</h2>
  <div>{{store_address}}</div>
  <div>Telp: {{store_phone}}</div>
  <hr>
  <h3 style="margin:10px 0 6px;">INVOICE SERVICE #{{invoice_number}}</h3>
  <div>No Service: {{service_number}}</div>
  <div>Tanggal: {{invoice_date}}</div>
  <div>Customer: {{customer_name}}</div>
  <div>Perangkat: {{service_device}}</div>
  <div>Metode: {{payment_method}}</div>
  <br>
  <table style="width:100%; border-collapse: collapse;" border="1" cellpadding="6">
    <thead>
      <tr><th>Qty</th><th>Deskripsi</th><th>Total</th></tr>
    </thead>
    <tbody>{{items_table}}</tbody>
  </table>
  <br>
  <div>Diagnosa: {{diagnosis}}</div>
  <div>Catatan: {{notes}}</div>
  <br>
  <div style="text-align:right;">Subtotal: Rp {{subtotal}}</div>
  <div style="text-align:right;">Diskon: Rp {{discount}}</div>
  <div style="text-align:right;">PPN: Rp {{tax_amount}}</div>
  <div style="text-align:right; font-size: 16px; font-weight: 700;">TOTAL: Rp {{total}}</div>
  <div style="text-align:right;">Bayar: Rp {{paid_amount}}</div>
  <div style="text-align:right;">Kembali: Rp {{change_amount}}</div>
  <div style="margin-top:10px;">Garansi: {{warranty_text}}</div>
</div>
HTML;
    }

    public static function defaultServiceReceiptTemplate(): string
    {
        return <<<'HTML'
<div style="font-family: Arial, sans-serif; font-size: 14px;">
  <h2 style="margin:0;">{{store_name}}</h2>
  <div>{{store_address}}</div>
  <div>Telp: {{store_phone}}</div>
  <hr>
  <h3 style="margin:10px 0 6px;">TANDA TERIMA SERVICE</h3>
  <div>No Service: {{service_number}}</div>
  <div>Tanggal: {{service_date}}</div>
  <div>Customer: {{customer_name}}</div>
  <br>
  <table style="width:100%; border-collapse: collapse;" border="1" cellpadding="6">
    <tr><td>Barang</td><td>{{service_device}}</td></tr>
    <tr><td>Model</td><td>{{service_model}}</td></tr>
    <tr><td>SN</td><td>{{serial_number}}</td></tr>
    <tr><td>Keluhan</td><td>{{complaint}}</td></tr>
    <tr><td>Aksesoris</td><td>{{accessories}}</td></tr>
    <tr><td>Uang Muka</td><td>Rp {{deposit}}</td></tr>
  </table>
  <br>
  <div>Cek status: {{progress_url}}</div>
  <div style="margin-top:8px;">
    <img src="{{progress_qr_url}}" style="width:120px;height:120px;" alt="QR Status Service">
  </div>
  <br>
  <div>Syarat singkat: Nota wajib dibawa saat pengambilan.</div>
</div>
HTML;
    }
}

