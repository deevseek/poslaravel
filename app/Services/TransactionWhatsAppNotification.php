<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Transaction;

class TransactionWhatsAppNotification
{
    public function __construct(private WhatsAppService $whatsApp)
    {
    }

    public function forTransaction(Transaction $transaction): array
    {
        $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name'));
        $storePhone = Setting::getValue(Setting::STORE_PHONE);
        $googleReviewUrl = Setting::getValue(Setting::GOOGLE_REVIEW_URL);
        $customerPhone = $transaction->customer?->phone;
        $customerName = $transaction->customer?->name ?? 'Pelanggan';

        $reviewLine = $googleReviewUrl
            ? "Yuk bantu kami dengan review di Google: {$googleReviewUrl}"
            : 'Yuk bantu kami dengan review di Google. Link review belum tersedia, silakan hubungi toko.';

        $message = "Halo {$customerName},\n\nTerima kasih sudah berbelanja di {$storeName}.\nInvoice: {$transaction->invoice_number}\nTotal belanja: Rp {$this->formatCurrency((float) $transaction->total)}\n\n{$reviewLine}\n\nKontak toko: {$storePhone}\nSalam,\n{$storeName}";

        return [
            'phone' => $customerPhone,
            'store_phone' => $storePhone,
            'google_review_url' => $googleReviewUrl,
            'message' => $message,
            'link' => $this->whatsApp->buildLink($customerPhone, $message),
            'web_link' => $this->whatsApp->buildWebLink($customerPhone, $message),
        ];
    }

    private function formatCurrency(float $amount): string
    {
        return number_format($amount, 0, ',', '.');
    }
}
