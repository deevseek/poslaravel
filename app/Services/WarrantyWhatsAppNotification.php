<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Warranty;
use Illuminate\Support\Collection;

class WarrantyWhatsAppNotification
{
    public function __construct(private WhatsAppService $whatsApp)
    {
    }

    public function forWarranty(Warranty $warranty): array
    {
        $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name'));
        $storePhone = Setting::getValue(Setting::STORE_PHONE);
        $phone = $warranty->customer?->phone;

        $claim = $warranty->claims
            ->sortByDesc(fn ($item) => $item->claim_date ?? $item->created_at)
            ->first();

        $claimNumber = $claim ? 'KLG-' . str_pad((string) $claim->id, 4, '0', STR_PAD_LEFT) : '-';
        $claimDate = $claim?->claim_date?->translatedFormat('d F Y') ?? '-';
        $claimNotes = $claim?->technician_notes ?: '-';
        $rejectReason = $claim?->rejected_reason ?: '-';
        $resolutionNotes = $claim?->logs
            ?->where('new_status', 'resolved')
            ->sortByDesc('created_at')
            ->first()
            ?->notes;
        $resolutionNotes = $resolutionNotes ?: '-';
        $closedAt = $claim?->closed_at?->translatedFormat('d F Y H:i') ?? '-';
        $warrantyUntil = $warranty->end_date?->translatedFormat('d F Y') ?? '-';

        $messages = [
            [
                'key' => 'received',
                'label' => 'Notifikasi Garansi Diterima',
                'message' => "Halo {$warranty->customer?->name},\n\nKlaim garansi Anda sudah kami terima.\n\nDetail Klaim\n- Nomor klaim: {$claimNumber}\n- Tanggal klaim: {$claimDate}\n- Catatan awal: {$claimNotes}\n\nTim kami akan melakukan pengecekan lebih lanjut.\nKontak toko: " . ($storePhone ?: '-') . "\n\nSalam,\n{$storeName}",
            ],
            [
                'key' => 'in_progress',
                'label' => 'Notifikasi Garansi Dikerjakan',
                'message' => "Halo {$warranty->customer?->name},\n\nUpdate klaim {$claimNumber}: unit Anda sedang kami kerjakan.\n\nRingkasan\n- Status: Sedang dikerjakan\n- Catatan teknisi: {$claimNotes}\n\nKami akan mengabari setelah proses selesai.\nKontak toko: " . ($storePhone ?: '-') . "\n\n{$storeName}",
            ],
            [
                'key' => 'done',
                'label' => 'Notifikasi Garansi Selesai',
                'message' => "Halo {$warranty->customer?->name},\n\nKlaim garansi {$claimNumber} sudah selesai dikerjakan.\n\nRincian\n- Status: Selesai\n- Catatan penyelesaian: {$resolutionNotes}\n- Masa garansi s/d: {$warrantyUntil}\n\nSilakan konfirmasi jadwal pengambilan.\nKontak toko: " . ($storePhone ?: '-') . "\n\n{$storeName}",
            ],
            [
                'key' => 'picked_up',
                'label' => 'Notifikasi Garansi Diambil',
                'message' => "Halo {$warranty->customer?->name},\n\nTerima kasih, unit untuk klaim {$claimNumber} sudah diambil.\n\nRingkasan\n- Waktu pengambilan: {$closedAt}\n- Masa garansi s/d: {$warrantyUntil}\n\nJika ada kendala lanjutan, silakan hubungi kami.\nKontak toko: " . ($storePhone ?: '-') . "\n\n{$storeName}",
            ],
            [
                'key' => 'canceled',
                'label' => 'Notifikasi Garansi Dibatalkan',
                'message' => "Halo {$warranty->customer?->name},\n\nKlaim garansi {$claimNumber} dibatalkan/tidak dapat diproses.\n\nAlasan: {$rejectReason}\n\nUntuk informasi lebih lanjut, silakan hubungi toko.\nKontak toko: " . ($storePhone ?: '-') . "\n\n{$storeName}",
            ],
        ];

        $notifications = Collection::make($messages)
            ->map(function (array $item) use ($phone) {
                $item['link'] = $this->whatsApp->buildLink($phone, $item['message']);
                $item['web_link'] = $this->whatsApp->buildWebLink($phone, $item['message']);

                return $item;
            })
            ->values()
            ->all();

        return [
            'phone' => $phone,
            'store_phone' => $storePhone,
            'items' => $notifications,
        ];
    }
}

