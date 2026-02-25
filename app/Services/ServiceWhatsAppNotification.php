<?php

namespace App\Services;

use App\Models\Service;
use App\Models\Setting;
use Illuminate\Support\Facades\URL;

class ServiceWhatsAppNotification
{
    public function __construct(private WhatsAppService $whatsApp)
    {
    }

    public function forService(Service $service): array
    {
        $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name'));
        $storePhone = Setting::getValue(Setting::STORE_PHONE);
        $serviceNumber = $this->formatServiceNumber($service);
        $progressPath = URL::signedRoute('services.progress', $service, absolute: false);
        $progressUrl = URL::to($progressPath);
        $serviceFee = (float) ($service->service_fee ?? 0);
        $sparepartTotal = $service->totalItems();
        $totalService = $sparepartTotal + $serviceFee;
        $warrantyDays = (int) $service->warranty_days;
        $invoiceNumber = $service->transaction?->invoice_number;

        $receivedAt = ($service->received_at ?? $service->created_at)?->translatedFormat('d F Y H:i') ?? '-';
        $deviceDetail = trim($service->device . ($service->model ? " ({$service->model})" : ''));
        $serialNumber = $service->serial_number ?: '-';
        $accessories = $service->accessories ?: '-';
        $deposit = $service->deposit > 0 ? $this->formatCurrency((float) $service->deposit) : '0';
        $storePhoneLabel = $storePhone ?: '-';
        $diagnosisCostLabel = $this->buildDiagnosisCostLabel($serviceFee, $sparepartTotal, $totalService);
        $inProgressCostLabel = $this->buildInProgressCostLabel($serviceFee, $sparepartTotal, $totalService);

        $googleReviewUrl = Setting::getValue(Setting::GOOGLE_REVIEW_URL);
        $reviewLine = $googleReviewUrl
            ? "Boleh bantu review layanan kami di Google: {$googleReviewUrl}"
            : 'Boleh bantu review layanan kami di Google. Link review belum tersedia, silakan hubungi toko.';

        $diagnosis = $service->diagnosis ?: '-';
        $notes = $service->notes ?: '-';

        $warrantyUntil = '-';
        if ($warrantyDays > 0 && ($service->created_at ?? $service->received_at)) {
            $warrantyUntil = ($service->created_at ?? $service->received_at)
                ->copy()
                ->addDays($warrantyDays)
                ->translatedFormat('d F Y');
        }

        $messages = [
            [
                'key' => 'created',
                'label' => 'Notifikasi Service Diterima',
                'message' => "Halo {$service->customer->name},\n\nTerima kasih sudah melakukan service di {$storeName}.\nService Anda sudah kami terima.\n\nDetail Service\n- Nomor: {$serviceNumber}\n- Tanggal diterima: {$receivedAt}\n- Perangkat: {$deviceDetail}\n- Serial/IMEI: {$serialNumber}\n- Aksesoris: {$accessories}\n- Keluhan: {$service->complaint}\n\nPantau progres service di: {$progressUrl}\nKontak toko: {$storePhoneLabel}\n\nSalam,\n{$storeName}",
            ],
            [
                'key' => 'diagnosis',
                'label' => 'Notifikasi Diagnosa & Biaya',
                'message' => "Halo {$service->customer->name},\n\nUpdate diagnosa/biaya untuk service {$serviceNumber}.\n\nDetail Diagnosa\n- Diagnosa: {$diagnosis}\n- Catatan: {$notes}\n- {$diagnosisCostLabel}\n- DP diterima: Rp {$deposit}\n\nKontak toko: {$storePhoneLabel}\nJika ada pertanyaan, silakan hubungi kami.\n\n{$storeName}",
            ],
            [
                'key' => 'in_progress',
                'label' => 'Notifikasi Service Dikerjakan',
                'message' => "Halo {$service->customer->name},\n\nUpdate service {$serviceNumber}: perangkat sedang dikerjakan.\n\nRingkasan\n- Diagnosa: {$diagnosis}\n- {$inProgressCostLabel}\n- Status: Dikerjakan\n\nKami akan mengabari setelah selesai.\nKontak toko: {$storePhoneLabel}\n\n{$storeName}",
            ],
            [
                'key' => 'done',
                'label' => 'Notifikasi Service Selesai',
                'message' => "Halo {$service->customer->name},\n\nService {$serviceNumber} sudah selesai.\n\nRincian Biaya\n- Total biaya: Rp " . $this->formatCurrency($totalService) . "\n- Garansi: {$warrantyDays} hari\n- Garansi s/d: {$warrantyUntil}\n\nSilakan ambil perangkat Anda di toko.\nKontak toko: {$storePhoneLabel}\n\n{$storeName}",
            ],
            [
                'key' => 'picked_up',
                'label' => 'Notifikasi Service Diambil',
                'message' => "Halo {$service->customer->name},\n\nTerima kasih. Service {$serviceNumber} sudah diambil." . ($invoiceNumber ? "\nInvoice: {$invoiceNumber}" : '') . "\n\nRingkasan\n- Garansi: {$warrantyDays} hari\n- Garansi s/d: {$warrantyUntil}\n\nSemoga perangkat berfungsi normal. Jika ada kendala, silakan hubungi kami.\nKontak toko: {$storePhoneLabel}\n\n{$storeName}",
            ],
            [
                'key' => 'review',
                'label' => 'Notifikasi Minta Review Service',
                'message' => "Halo {$service->customer->name},\n\nTerima kasih sudah mempercayakan service di {$storeName}.\nService: {$serviceNumber}" . ($invoiceNumber ? "\nInvoice: {$invoiceNumber}" : '') . "\n\n{$reviewLine}\n\nMasukan Anda sangat berarti untuk peningkatan layanan kami.\nKontak toko: {$storePhoneLabel}\n\n{$storeName}",
            ],
            [
                'key' => 'canceled',
                'label' => 'Notifikasi Service Dibatalkan',
                'message' => "Halo {$service->customer->name},\n\nInformasi service {$serviceNumber}: status dibatalkan.\n\nJika ada pertanyaan, silakan hubungi kami.\nKontak toko: {$storePhoneLabel}\n\n{$storeName}",
            ],
        ];

        $phone = $service->customer?->phone;

        $notifications = array_map(function (array $item) use ($phone) {
            $item['link'] = $this->whatsApp->buildLink($phone, $item['message']);
            $item['web_link'] = $this->whatsApp->buildWebLink($phone, $item['message']);

            return $item;
        }, $messages);

        return [
            'phone' => $phone,
            'store_phone' => $storePhone,
            'items' => $notifications,
        ];
    }

    private function formatServiceNumber(Service $service): string
    {
        return $service->service_number;
    }

    private function formatCurrency(float $amount): string
    {
        return number_format($amount, 0, ',', '.');
    }

    private function buildDiagnosisCostLabel(float $serviceFee, float $sparepartTotal, float $totalService): string
    {
        if ($serviceFee > 0 && $sparepartTotal > 0) {
            return 'Total estimasi biaya (jasa + sparepart): Rp ' . $this->formatCurrency($totalService);
        }

        if ($serviceFee > 0) {
            return 'Biaya jasa: Rp ' . $this->formatCurrency($serviceFee);
        }

        if ($sparepartTotal > 0) {
            return 'Biaya sparepart: Rp ' . $this->formatCurrency($sparepartTotal);
        }

        return 'Biaya: Rp 0';
    }

    private function buildInProgressCostLabel(float $serviceFee, float $sparepartTotal, float $totalService): string
    {
        if ($serviceFee > 0 && $sparepartTotal > 0) {
            return 'Total biaya (jasa + sparepart): Rp ' . $this->formatCurrency($totalService);
        }

        if ($serviceFee > 0) {
            return 'Biaya jasa: Rp ' . $this->formatCurrency($serviceFee);
        }

        if ($sparepartTotal > 0) {
            return 'Biaya sparepart: Rp ' . $this->formatCurrency($sparepartTotal);
        }

        return 'Biaya: Rp 0';
    }
}
