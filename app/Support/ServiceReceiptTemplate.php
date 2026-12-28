<?php

namespace App\Support;

use App\Models\Service;
use App\Models\Transaction;

/**
 * Membangun template struk servis (tanda terima dan invoice) untuk aplikasi Flutter.
 * Response JSON ini dipakai aplikasi Android untuk mencetak ke printer SPP.
 */
final class ServiceReceiptTemplate
{
    public const RECEIPT = 'service_receipt';

    public const INVOICE = 'service_invoice';

    public const VERSION = 1;

    /**
     * @param  array<string, mixed>  $store
     * @param  list<string>  $warrantyTermLines
     * @return array<string, mixed>
     */
    public static function buildReceipt(
        Service $service,
        array $store,
        array $warrantyTermLines,
        mixed $user = null,
    ): array {
        $issuedAt = $service->created_at ?? now();
        $items = self::items($service->items);
        if ((float) $service->service_fee > 0) {
            $items[] = self::serviceFeeItem((float) $service->service_fee);
        }

        $totals = [
            'subtotal' => (float) $service->subtotalBeforeTax(),
            'discount' => 0.0,
            'tax' => (float) $service->tax_amount,
            'tax_rate' => (float) $service->tax_rate,
            'total' => (float) $service->grandTotal(),
            'paid' => 0.0,
            'change' => 0.0,
            'remaining' => (float) $service->grandTotal(),
            'deposit' => (float) $service->deposit,
            'payable' => max((float) $service->grandTotal() - (float) $service->deposit, 0),
        ];

        return [
            'template' => self::RECEIPT,
            'version' => self::VERSION,
            'store' => ReceiptTemplate::buildStore($store),
            'header' => [
                'invoice_number' => null,
                'issued_at' => $issuedAt->toIso8601String(),
                'issued_at_formatted' => $issuedAt->format('d/m/Y H:i'),
                'customer_name' => $service->customer?->name ?? 'Tamu',
                'payment_method' => '',
                'payment_method_label' => 'Tanda Terima',
                'service_number' => (string) $service->service_number,
                'customer_phone' => $service->customer?->phone ?? '',
                'device' => (string) $service->device,
                'model' => (string) ($service->model ?? ''),
                'serial_number' => (string) ($service->serial_number ?? ''),
                'technician_name' => (string) ($service->technician_name ?? ''),
                'complaint' => (string) ($service->complaint ?? ''),
                'accessories' => (string) ($service->accessories ?? ''),
                'deposit' => (float) $service->deposit,
            ],
            'items' => $items,
            'totals' => $totals,
            'warranty_items' => [],
            'warranty_terms' => self::stringList($warrantyTermLines),
            'footer' => [
                'thank_you' => 'Terima kasih telah mempercayai layanan kami.',
                'signature_customer' => 'PELANGGAN',
                'signature_admin' => is_string($user?->name ?? null) ? $user->name : 'ADMIN',
                'store_name' => (string) ($store['name'] ?? ''),
            ],
            'paper_sizes' => ReceiptTemplate::PAPER_SIZES,
            'paper_profiles' => ReceiptTemplate::paperProfiles(),
            'timezone' => config('app.timezone'),
            'terms_numbered' => false,
            'tracking' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $store
     * @param  list<string>  $warrantyTermLines
     * @return array<string, mixed>
     */
    public static function buildInvoice(
        Service $service,
        array $store,
        array $warrantyTermLines,
        mixed $user = null,
    ): array {
        $transaction = $service->transaction;

        if (! $transaction instanceof Transaction) {
            throw new \InvalidArgumentException('Invoice servis belum memiliki transaksi.');
        }

        $issuedAt = $transaction->created_at ?? $service->created_at ?? now();
        $warrantyStart = $service->picked_up_at ?? $issuedAt;
        $warrantyEnd = $service->warranty_days > 0
            ? $warrantyStart->copy()->addDays((int) $service->warranty_days)
            : null;

        $items = self::items($service->items);
        if ((float) $service->service_fee > 0) {
            $items[] = self::serviceFeeItem((float) $service->service_fee);
        }

        $subtotal = (float) $transaction->subtotal;
        $discount = (float) $transaction->discount;
        $total = (float) $transaction->total;
        $paid = (float) $transaction->paid_amount;

        $totals = [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => (float) $transaction->tax_amount,
            'tax_rate' => (float) $transaction->tax_rate,
            'total' => $total,
            'paid' => $paid,
            'change' => (float) $transaction->change_amount,
            'remaining' => max($total - $paid, 0),
            'deposit' => (float) $service->deposit,
            'payable' => max($total - (float) $service->deposit, 0),
        ];

        return [
            'template' => self::INVOICE,
            'version' => self::VERSION,
            'store' => ReceiptTemplate::buildStore($store),
            'header' => [
                'invoice_number' => (string) $transaction->invoice_number,
                'issued_at' => $issuedAt->toIso8601String(),
                'issued_at_formatted' => $issuedAt->format('d/m/Y H:i'),
                'customer_name' => $service->customer?->name ?? 'Tamu',
                'payment_method' => (string) $transaction->payment_method,
                'payment_method_label' => strtoupper(str_replace('-', ' ', (string) $transaction->payment_method)),
                'service_number' => (string) $service->service_number,
                'customer_phone' => $service->customer?->phone ?? '',
                'device' => (string) $service->device,
                'model' => (string) ($service->model ?? ''),
                'serial_number' => (string) ($service->serial_number ?? ''),
                'technician_name' => (string) ($service->technician_name ?? ''),
                'diagnosis' => (string) ($service->diagnosis ?? ''),
                'notes' => (string) ($service->notes ?? ''),
                'accessories' => (string) ($service->accessories ?? ''),
                'deposit' => (float) $service->deposit,
                'warranty_days' => (int) $service->warranty_days,
                'warranty_end' => $warrantyEnd?->format('d/m/Y'),
            ],
            'items' => $items,
            'totals' => $totals,
            'warranty_items' => $service->warranty_days > 0
                ? [self::warrantyItem($service, $warrantyStart, $warrantyEnd)]
                : [],
            'warranty_terms' => self::stringList($warrantyTermLines),
            'footer' => [
                'thank_you' => 'Terima kasih telah mempercayai layanan kami.',
                'signature_customer' => 'PELANGGAN',
                'signature_admin' => is_string($user?->name ?? null) ? $user->name : 'ADMIN',
                'store_name' => (string) ($store['name'] ?? ''),
            ],
            'paper_sizes' => ReceiptTemplate::PAPER_SIZES,
            'paper_profiles' => ReceiptTemplate::paperProfiles(),
            'timezone' => config('app.timezone'),
            'terms_numbered' => true,
            'tracking' => [],
        ];
    }

    /**
     * @param  iterable<mixed>  $items
     * @return list<array<string, mixed>>
     */
    private static function items(iterable $items): array
    {
        return collect($items)->map(fn ($item): array => [
            'id' => $item->id,
            'name' => $item->product?->name ?? $item->product_name ?? 'Item',
            'sku' => $item->product?->sku ?? $item->product_sku ?? '',
            'quantity' => (int) $item->quantity,
            'unit_price' => (float) $item->price,
            'discount' => 0.0,
            'subtotal' => (float) $item->total,
            'serial_numbers' => [],
        ])->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private static function serviceFeeItem(float $fee): array
    {
        return [
            'id' => 'service-fee',
            'name' => 'Jasa Service',
            'sku' => 'SERVICE-FEE',
            'quantity' => 1,
            'unit_price' => $fee,
            'discount' => 0.0,
            'subtotal' => $fee,
            'serial_numbers' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function warrantyItem(Service $service, mixed $start, mixed $end): array
    {
        return [
            'name' => (string) $service->device,
            'days' => (int) $service->warranty_days,
            'start' => $start->format('d/m/Y'),
            'end' => $end?->format('d/m/Y') ?? '',
        ];
    }

    /**
     * @param  mixed  $values
     * @return list<string>
     */
    private static function stringList(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_map(
            fn (mixed $value): string => trim((string) $value),
            array_filter($values, fn (mixed $value): bool => is_scalar($value) && trim((string) $value) !== ''),
        ));
    }
}