<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\PhotobookOrder;
use App\Models\PhotobookOrderProject;
use App\Models\PhotobookProduct;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreatePhotobookTestOrderCommand extends Command
{
    protected $signature = 'photobook:create-test-order {--order= : Custom order number. Example: PB-TEST-0001}';

    protected $description = 'Buat order test PhotoBook untuk pengujian webhook Midtrans (developer/testing only).';

    public function handle(): int
    {
        $orderNumber = $this->resolveOrderNumber();

        $existingOrder = PhotobookOrder::query()
            ->where('order_number', $orderNumber)
            ->first();

        if ($existingOrder) {
            $this->warn('Order test sudah ada');
            $this->outputOrderSummary($existingOrder, false);

            return self::SUCCESS;
        }

        $customer = Customer::query()->orderBy('id')->first();
        if (! $customer) {
            $customer = Customer::query()->create([
                'name' => 'Test Customer PhotoBook',
                'email' => 'photobook-test@example.com',
                'phone' => '081234567890',
            ]);
        }

        $product = PhotobookProduct::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if (! $product) {
            $this->error('Belum ada Produk PhotoBook. Buat produk PhotoBook dulu.');

            return self::FAILURE;
        }

        $design = $product->designs()
            ->where('photobook_contributor_designs.status', 'approved')
            ->where('photobook_contributor_designs.is_active', true)
            ->wherePivot('is_active', true)
            ->orderBy('photobook_product_designs.id')
            ->first();

        if (! $design) {
            $this->warn('Produk belum punya desain aktif. Order test dibuat tanpa desain.');
        }

        $designPrice = (float) ($design?->price ?? 0);
        $basePrice = (float) $product->base_price;
        $subtotalPrint = $basePrice + $designPrice;

        $payload = [
            'order_number' => $orderNumber,
            'midtrans_order_id' => $orderNumber,
            'customer_id' => $customer->id,
            'photobook_product_id' => $product->id,
            'product_id' => $product->id,
            'contributor_design_id' => $design?->id,
            'contributor_id' => $design?->contributor_id,
            'product_name' => $product->name,
            'design_title' => $design?->title,
            'size' => $product->size,
            'page_count' => (int) $product->default_pages,
            'pages' => (int) $product->default_pages,
            'print_quantity' => 1,
            'quantity' => 1,
            'base_print_price' => $basePrice,
            'base_price' => $basePrice,
            'additional_page_price' => (float) $product->additional_page_price,
            'additional_page_total' => 0,
            'design_price' => $designPrice,
            'subtotal_print' => $subtotalPrint,
            'shipping_cost' => 0,
            'total_amount' => $subtotalPrint,
            'total_price' => $subtotalPrint,
            'payment_status' => 'pending',
            'production_status' => 'waiting_payment',
            'shipping_status' => 'waiting',
            'order_status' => 'pending_payment',
            'final_pdf_status' => 'uploaded',
            'print_file_ready' => true,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'customer_email' => $customer->email,
            'cover_type' => $product->cover_type ?: '-',
            'paper_type' => $product->paper_type ?: '-',
            'delivery_method' => 'pickup',
            'discount' => 0,
        ];

        $order = DB::transaction(function () use ($payload, $product, $design): PhotobookOrder {
            $orderData = $this->filterExistingColumns('photobook_orders', $payload);
            $order = PhotobookOrder::query()->create($orderData);

            if (Schema::hasTable('photobook_order_projects')) {
                $projectPayload = [
                    'photobook_order_id' => $order->id,
                    'design_id' => $design?->id,
                    'project_json' => [
                        'product_id' => $product->id,
                        'design_id' => $design?->id,
                        'pages' => [],
                    ],
                    'final_pdf' => null,
                    'export_status' => 'uploaded',
                ];

                PhotobookOrderProject::query()->create(
                    $this->filterExistingColumns('photobook_order_projects', $projectPayload)
                );
            }

            return $order;
        });

        $this->outputOrderSummary($order->fresh(['customer', 'product', 'contributorDesign']), true);

        return self::SUCCESS;
    }

    private function resolveOrderNumber(): string
    {
        $option = (string) $this->option('order');
        if ($option !== '') {
            return $option;
        }

        $date = Carbon::now()->format('Ymd');
        $prefix = "PB-TEST-{$date}-";

        $lastOrder = PhotobookOrder::query()
            ->where('order_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = $lastOrder
            ? ((int) substr((string) $lastOrder->order_number, -4)) + 1
            : 1;

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function filterExistingColumns(string $table, array $payload): array
    {
        $columns = array_flip(Schema::getColumnListing($table));

        return array_filter(
            $payload,
            static fn ($value, $key) => isset($columns[$key]),
            ARRAY_FILTER_USE_BOTH
        );
    }

    private function outputOrderSummary(PhotobookOrder $order, bool $isNew): void
    {
        $prefix = $isNew ? 'Order test berhasil dibuat:' : 'Data order test:';
        $this->line($prefix);
        $this->line('Order Number: ' . $order->order_number);
        $this->line('Midtrans Order ID: ' . ($order->midtrans_order_id ?: $order->order_number));
        $this->line('Customer: ' . ($order->customer_name ?: $order->customer?->name ?: '-'));
        $this->line('Product: ' . ($order->product_name ?: $order->product?->name ?: '-'));
        $this->line('Design: ' . ($order->design_title ?: $order->contributorDesign?->title ?: '-'));
        $this->line('Total amount: ' . (string) ($order->total_amount ?? $order->total_price));
        $this->line('Payment status: ' . (string) $order->payment_status);
        $this->line('Production status: ' . (string) $order->production_status);
        $this->newLine();

        $total = number_format((float) ($order->total_amount ?? $order->total_price ?? 0), 2, '.', '');

        $this->line('Gunakan order_id ini untuk test webhook Midtrans.');
        $this->newLine();
        $this->line('ORDER_ID="' . $order->order_number . '"');
        $this->line('STATUS_CODE="200"');
        $this->line('GROSS_AMOUNT="' . $total . '"');
        $this->line('SERVER_KEY="ISI_SERVER_KEY_MIDTRANS"');
        $this->newLine();
        $this->line('SIGNATURE=$(php -r "echo hash(\'sha512\', \"${ORDER_ID}${STATUS_CODE}${GROSS_AMOUNT}${SERVER_KEY}\");")');
        $this->newLine();
        $this->line('curl -X POST https://profesionalservis.my.id/api/midtrans/webhook \\');
        $this->line('  -H "Content-Type: application/json" \\');
        $this->line('  -d "{');
        $this->line('    \\"order_id\\": \\"${ORDER_ID}\\",');
        $this->line('    \\"transaction_status\\": \\"settlement\\",');
        $this->line('    \\"status_code\\": \\"${STATUS_CODE}\\",');
        $this->line('    \\"gross_amount\\": \\"${GROSS_AMOUNT}\\",');
        $this->line('    \\"payment_type\\": \\"qris\\",');
        $this->line('    \\"fraud_status\\": \\"accept\\",');
        $this->line('    \\"signature_key\\": \\"${SIGNATURE}\\"');
        $this->line('  }"');
    }
}
