<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Services\WarrantyWhatsAppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarrantyWhatsAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_warranty_notifications_include_requested_templates(): void
    {
        Setting::setValue(Setting::STORE_NAME, 'Toko Garansi');
        Setting::setValue(Setting::STORE_PHONE, '081200000000');

        $customer = Customer::create([
            'name' => 'Andi',
            'phone' => '08123456789',
        ]);

        $warranty = Warranty::create([
            'type' => Warranty::TYPE_SERVICE,
            'reference_id' => 101,
            'customer_id' => $customer->id,
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'description' => 'Garansi service printer',
            'status' => Warranty::STATUS_IN_SERVICE,
            'max_claims' => 2,
            'claims_used' => 0,
        ]);

        $claim = WarrantyClaim::create([
            'warranty_id' => $warranty->id,
            'claim_date' => now()->toDateString(),
            'technician_notes' => 'Mesin macet',
            'status' => WarrantyClaim::STATUS_RESOLVED,
            'rejected_reason' => 'Sparepart tidak tersedia',
            'closed_at' => now(),
        ]);

        $claim->logs()->create([
            'old_status' => WarrantyClaim::STATUS_IN_SERVICE,
            'new_status' => WarrantyClaim::STATUS_RESOLVED,
            'notes' => 'Penggantian roller selesai',
        ]);

        $notification = app(WarrantyWhatsAppNotification::class)->forWarranty($warranty->fresh('customer', 'claims.logs'));

        $this->assertSame('08123456789', $notification['phone']);

        $items = collect($notification['items']);
        $this->assertNotNull($items->firstWhere('key', 'received'));
        $this->assertNotNull($items->firstWhere('key', 'in_progress'));
        $this->assertNotNull($items->firstWhere('key', 'done'));
        $this->assertNotNull($items->firstWhere('key', 'picked_up'));
        $this->assertNotNull($items->firstWhere('key', 'canceled'));

        $doneMessage = $items->firstWhere('key', 'done')['message'];
        $this->assertStringContainsString('Penggantian roller selesai', $doneMessage);

        $canceledMessage = $items->firstWhere('key', 'canceled')['message'];
        $this->assertStringContainsString('Sparepart tidak tersedia', $canceledMessage);
    }
}
