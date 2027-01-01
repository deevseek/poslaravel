<?php

namespace App\Support;

use App\Models\Transaction;
use Illuminate\Support\Str;

/**
 * Membangun struk POS dari data transaksi, toko, dan syarat garansi.
 * Response ini dipakai aplikasi Flutter untuk mencetak struk ke printer SPP.
 */
final class ReceiptTemplate
{
    public const NAME = 'pos_receipt';

    public const VERSION = 1;

    public const PAPER_SIZES = ['58', '80'];

    /** Lebar karakter ESC/POS untuk setiap ukuran kertas thermal. */
    public const PAPER_PROFILES = [
        '58' => ['chars' => 32, 'label' => '58 mm'],
        '80' => ['chars' => 48, 'label' => '80 mm'],
    ];

    /**
     * @return array<string, array{chars: int, label: string}>
     */
    public static function paperProfiles(): array
    {
        return self::PAPER_PROFILES;
    }

    /**
     * @param  array<string, mixed>  $store
     * @return array<string, mixed>
     */
    public static function buildStore(array $store): array
    {
        $logo = $store['logo_url'] ?? $store['logo'] ?? null;
        if (is_string($logo) && $logo !== '') {
            $logo = Str::startsWith($logo, ['http', 'https']) ? $logo : asset($logo);
        } else {
            $logo = null;
        }

        return [
            'name' => (string) ($store['name'] ?? ''),
            'address' => (string) ($store['address'] ?? ''),
            'phone' => (string) ($store['phone'] ?? ''),
            'bank_account_number' => (string) ($store['bank_account_number'] ?? ''),
            'bank_account_numbers' => self::stringList($store['bank_account_numbers'] ?? []),
            'npwp_number' => (string) ($store['npwp_number'] ?? ''),
            'hours' => (string) ($store['hours'] ?? ''),
            'logo_url' => $logo,
        ];
    }

    /**
     * @param  array<string, mixed>  $store
     * @param  list<string>  $warrantyTermLines
     * @return array<string, mixed>
     */
    public static function build(
        Transaction $transaction,
        array $store,
        array $warrantyTermLines,
        mixed $user = null,
    ): array {
        $issuedAt = $transaction->created_at ?? now();
        $items = $transaction->items->map(fn ($item): array => [
            'id' => $item->id,
            'name' => $item->productDisplayName(),
            'sku' => $item->productDisplaySku(),
            'quantity' => (int) $item->quantity,
            'unit_price' => (float) $item->price,
            'discount' => (float) $item->discount,
            'discount_percent' => (float) ($item->discount_percent ?? 0),
            'gross_subtotal' => (float) $item->price * (int) $item->quantity,
            'subtotal' => (float) $item->total,
            'serial_numbers' => self::serialNumbers($item->serial_numbers ?? []),
        ])->values()->all();

        $warrantyItems = $transaction->items
            ->filter(fn ($item): bool => $item->productWarrantyDays() > 0)
            ->map(fn ($item): array => [
                'name' => $item->productDisplayName(),
                'days' => $item->productWarrantyDays(),
                'start' => $issuedAt->format('d/m/Y'),
                'end' => $issuedAt->copy()->addDays($item->productWarrantyDays())->format('d/m/Y'),
            ])
            ->values()
            ->all();

        $paid = (float) ($transaction->paid_amount ?? 0);
        $total = (float) ($transaction->total ?? 0);
        $change = (float) ($transaction->change_amount ?? 0);

        return [
            'template' => self::NAME,
            'version' => self::VERSION,
            'store' => self::buildStore($store),
            'header' => [
                'invoice_number' => (string) $transaction->invoice_number,
                'issued_at' => $issuedAt->toIso8601String(),
                'issued_at_formatted' => $issuedAt->format('d/m/Y H:i'),
                'customer_name' => $transaction->customer?->name ?? '-',
                'payment_method' => (string) $transaction->payment_method,
                'payment_method_label' => strtoupper(
                    str_replace('-', ' ', (string) $transaction->payment_method),
                ),
            ],
            'items' => $items,
            'warranty_items' => $warrantyItems,
            'totals' => [
                'subtotal' => (float) ($transaction->subtotal ?? 0),
                'discount' => (float) ($transaction->discount ?? 0),
                'item_discount' => (float) ($transaction->item_discount ?? 0),
                'total_discount' => (float) ($transaction->totalDiscount() ?? 0),
                'tax' => (float) ($transaction->tax_amount ?? 0),
                'tax_rate' => (float) ($transaction->tax_rate ?? 0),
                'total' => $total,
                'paid' => $paid,
                'change' => $change,
                'remaining' => max($total - $paid, 0),
            ],
            'warranty_terms' => self::stringList($warrantyTermLines),
            'footer' => [
                'thank_you' => 'Terima kasih atas kepercayaan Anda.',
                'signature_customer' => 'PELANGGAN',
                'signature_admin' => is_string($user?->name ?? null) ? $user->name : 'ADMIN',
                'store_name' => (string) ($store['name'] ?? ''),
            ],
            'paper_sizes' => self::PAPER_SIZES,
            'paper_profiles' => self::paperProfiles(),
            'timezone' => config('app.timezone'),
            'terms_numbered' => true,
        ];
    }

    /**
     * @param  mixed  $serialNumbers
     * @return list<string>
     */
    private static function serialNumbers(mixed $serialNumbers): array
    {
        if (! is_array($serialNumbers)) {
            return [];
        }

        return array_values(array_map(
            fn (mixed $serial): string => trim((string) $serial),
            array_filter(
                $serialNumbers,
                fn (mixed $serial): bool => is_scalar($serial) && trim((string) $serial) !== '',
            ),
        ));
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