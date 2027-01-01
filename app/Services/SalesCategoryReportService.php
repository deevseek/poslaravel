<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Membangun laporan penjualan per kategori dari transaction_items.
 *
 * Data lama tanpa diskon per item tetap dihitung: diskon transaksi
 * dialokasikan proporsional ke garis item dan ditandai estimasi.
 * Item jasa dengan product_id null diletakkan di bagian "Jasa/Lainnya",
 * bukan di kategori produk.
 */
class SalesCategoryReportService
{
    /**
     * @return array<string, mixed>
     */
    public function report(Carbon $start, Carbon $end): array
    {
        $lines = DB::table('transaction_items as ti')
            ->join('transactions as t', 't.id', '=', 'ti.transaction_id')
            ->leftJoin('products as p', 'p.id', '=', 'ti.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->whereBetween('t.created_at', [
                $start->copy()->startOfDay(),
                $end->copy()->endOfDay(),
            ])
            ->select([
                'ti.id as item_id',
                'ti.transaction_id',
                'ti.quantity',
                'ti.price',
                'ti.discount',
                'ti.discount_percent',
                'ti.total as item_total',
                't.discount as transaction_discount',
                't.subtotal as transaction_subtotal',
                't.total as transaction_total',
                't.invoice_number',
                't.payment_method',
                'p.id as product_id',
                'p.name as product_name',
                'p.sku as product_sku',
                'c.id as category_id',
                'c.name as category_name',
            ])
            ->orderBy('t.created_at')
            ->get();

        $byTransaction = $lines->groupBy('transaction_id');

        $categories = Collection::make();
        $other = [
            'name' => 'Jasa/Lainnya',
            'quantity' => 0,
            'gross' => 0.0,
            'item_discount' => 0.0,
            'transaction_discount' => 0.0,
            'net' => 0.0,
            'products' => Collection::make(),
            'is_estimated' => false,
        ];

        foreach ($byTransaction as $transactionLines) {
            $first = $transactionLines->first();
            $transactionSubtotal = (float) $first->transaction_subtotal;
            $transactionDiscount = (float) $first->transaction_discount;
            $grossTotal = $transactionLines->sum(
                fn ($line) => (float) $line->price * (int) $line->quantity,
            );

            $allocated = 0.0;
            $lastIndex = $transactionLines->count() - 1;

            foreach ($transactionLines as $index => $line) {
                $gross = (float) $line->price * (int) $line->quantity;
                $itemDiscount = min(
                    $gross,
                    (float) $line->discount > 0
                        ? (float) $line->discount
                        : $gross * (float) $line->discount_percent / 100,
                );
                $share = $transactionSubtotal > 0
                    ? $gross / $transactionSubtotal
                    : (1 / max(1, $transactionLines->count()));
                $transactionShare = $index === $lastIndex
                    ? max(0.0, $transactionDiscount - $allocated)
                    : min($transactionDiscount, $transactionDiscount * $share);
                $allocated += $transactionShare;

                $product = [
                    'product_id' => $line->product_id,
                    'name' => $line->product_name ?: 'Jasa/Lainnya',
                    'sku' => $line->product_sku,
                    'quantity' => (int) $line->quantity,
                    'price' => (float) $line->price,
                    'gross' => round($gross, 2),
                    'item_discount' => round($itemDiscount, 2),
                    'transaction_discount' => round($transactionShare, 2),
                    'discount' => round($itemDiscount + $transactionShare, 2),
                    'subtotal' => round(max(0.0, $gross - $itemDiscount - $transactionShare), 2),
                ];

                $isService = $line->product_id === null;
                $key = $isService ? 'other' : ($line->category_id ?: 'tanpa-kategori');
                $bucket = $key === 'other' ? $other : $categories->get($key);

                if ($bucket === null) {
                    $bucket = [
                        'id' => $line->category_id,
                        'name' => $isService ? 'Jasa/Lainnya' : ($line->category_name ?: 'Tanpa Kategori'),
                        'quantity' => 0,
                        'gross' => 0.0,
                        'item_discount' => 0.0,
                        'transaction_discount' => 0.0,
                        'net' => 0.0,
                        'products' => Collection::make(),
                        'is_estimated' => false,
                    ];
                    if ($isService) {
                        $other = $bucket;
                    } else {
                        $categories->put($key, $bucket);
                    }
                }

                $bucket['quantity'] += $product['quantity'];
                $bucket['gross'] += $product['gross'];
                $bucket['item_discount'] += $product['item_discount'];
                $bucket['transaction_discount'] += $product['transaction_discount'];
                $bucket['net'] += $product['subtotal'];
                $bucket['products']->push($product);

                if ($key !== 'other') {
                    $categories->put($key, $bucket);
                } else {
                    $other = $bucket;
                }
            }
        }

        foreach ($categories as &$category) {
            $category['gross'] = round($category['gross'], 2);
            $category['item_discount'] = round($category['item_discount'], 2);
            $category['transaction_discount'] = round($category['transaction_discount'], 2);
            $category['net'] = round($category['net'], 2);
            $category['is_estimated'] = $this->hasLegacyDiscount($category);
            $category['products'] = $category['products']
                ->sortBy('name')
                ->values()
                ->all();
        }
        unset($category);

        $other['gross'] = round($other['gross'], 2);
        $other['item_discount'] = round($other['item_discount'], 2);
        $other['transaction_discount'] = round($other['transaction_discount'], 2);
        $other['net'] = round($other['net'], 2);
        $other['products'] = $other['products']->sortBy('name')->values()->all();

        $categories = $categories
            ->sortBy(fn ($category) => strnatcasecmp($category['name'], 'Tanpa Kategori'))
            ->values();

        $grandGross = round($categories->sum('gross') + $other['gross'], 2);
        $grandItemDiscount = round($categories->sum('item_discount') + $other['item_discount'], 2);
        $grandTransactionDiscount = round($categories->sum('transaction_discount') + $other['transaction_discount'], 2);
        $grandNet = round($categories->sum('net') + $other['net'], 2);

        $financePenjualan = (float) DB::table('finances')
            ->where('type', 'income')
            ->where('category', 'Penjualan')
            ->where('source', 'pos')
            ->whereBetween('recorded_at', [$start->toDateString(), $end->toDateString()])
            ->sum('nominal');

        return [
            'period' => [
                'from' => $start->toDateString(),
                'to' => $end->toDateString(),
            ],
            'categories' => $categories->all(),
            'other' => $other,
            'grand_total' => [
                'quantity' => $categories->sum('quantity') + $other['quantity'],
                'gross' => $grandGross,
                'item_discount' => $grandItemDiscount,
                'transaction_discount' => $grandTransactionDiscount,
                'net' => $grandNet,
            ],
            'reconciliation' => [
                'description' => 'Nilai penjualan transaksi vs penerimaan Finance source=pos category=Penjualan.',
                'transactions_net' => $grandNet,
                'finance_penjualan_paid' => round($financePenjualan, 2),
                'difference' => round($grandNet - $financePenjualan, 2),
                'note' => 'Selisih wajar karena Finance memakai nominal penerimaan/DP, pajak, ongkir, dan transaksi utang; bukan pergeseran angka kategori.',
            ],
        ];
    }

    private function hasLegacyDiscount(array $category): bool
    {
        return $category['item_discount'] <= 0 && $category['transaction_discount'] > 0;
    }
}