<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\TransactionWhatsAppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionWhatsAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_review_notification_contains_google_review_link(): void
    {
        Setting::setValue(Setting::GOOGLE_REVIEW_URL, 'https://g.page/r/test/review');

        $customer = Customer::create([
            'name' => 'Andi',
            'phone' => '08123456789',
        ]);

        $category = Category::create(['name' => 'Aksesoris']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Mouse',
            'sku' => 'MS-' . uniqid(),
            'price' => 100000,
            'stock' => 10,
        ]);

        $transaction = Transaction::create([
            'invoice_number' => 'INV-20260101-0001',
            'customer_id' => $customer->id,
            'subtotal' => 100000,
            'discount' => 0,
            'total' => 100000,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
            'change_amount' => 0,
        ]);

        TransactionItem::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 100000,
            'total' => 100000,
        ]);

        $payload = app(TransactionWhatsAppNotification::class)->forTransaction($transaction->fresh('customer'));

        $this->assertStringContainsString('https://g.page/r/test/review', $payload['message']);
        $this->assertNotNull($payload['link']);
        $this->assertStringContainsString('wa.me', $payload['link']);
    }
}
