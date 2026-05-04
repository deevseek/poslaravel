<?php

namespace App\Services\Printing;

use App\Models\Customer;
use App\Models\PrintFinishing;
use App\Models\PrintProduct;

class OrderPriceEstimator
{
    public function estimate(array $payload): array
    {
        $qty = max((float) ($payload['qty'] ?? 0), 1);
        $product = isset($payload['product_id']) ? PrintProduct::query()->find($payload['product_id']) : null;
        $finishing = isset($payload['finishing_id']) ? PrintFinishing::query()->find($payload['finishing_id']) : null;

        $basePrice = $this->resolveBasePriceByCustomerCategory(
            $product,
            $qty,
            $this->resolveCustomerCategory($payload)
        );
        $finishingFee = (float) ($finishing?->extra_price ?? 0);
        $priorityMultiplier = $this->priorityMultiplier((string) ($payload['priority'] ?? 'normal'));
        $cuttingFee = $this->cuttingFee((string) ($payload['cutting_type'] ?? 'standar'));

        $unitPrice = round((($basePrice + $finishingFee + $cuttingFee) * $priorityMultiplier), 2);
        $itemsSubtotal = round($unitPrice * $qty, 2);

        $extraCost = (float) ($payload['extra_cost'] ?? 0);
        $designCost = (float) ($payload['design_cost'] ?? 0);
        $shippingCost = (float) ($payload['shipping_cost'] ?? 0);
        $revisionCost = (float) ($payload['revision_cost'] ?? 0);
        $discount = (float) ($payload['discount'] ?? 0);
        $taxRate = max((float) ($payload['tax'] ?? 0), 0);

        $beforeTax = max($itemsSubtotal + $extraCost + $designCost + $shippingCost + $revisionCost - $discount, 0);
        $taxAmount = round($beforeTax * ($taxRate / 100), 2);
        $subtotal = round($beforeTax + $taxAmount, 2);

        return [
            'unit_price' => $unitPrice,
            'items_subtotal' => $itemsSubtotal,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
        ];
    }

    private function resolveCustomerCategory(array $payload): string
    {
        $payloadCategory = strtolower(trim((string) ($payload['customer_category'] ?? '')));
        if ($payloadCategory !== '') {
            return $payloadCategory;
        }

        $customerId = $payload['customer_id'] ?? null;
        if (! $customerId) {
            return 'pelanggan biasa';
        }

        $category = Customer::query()
            ->whereKey($customerId)
            ->value('category');

        return strtolower(trim((string) ($category ?: 'pelanggan biasa')));
    }

    private function resolveBasePriceByCustomerCategory(?PrintProduct $product, float $qty, string $customerCategory): float
    {
        if (! $product) {
            return 0;
        }

        $resellerMinQty = (float) max((int) ($product->reseller_min_qty ?? 1), 1);
        $basePrice = (float) ($product->base_price ?? 0);

        if ($qty < $resellerMinQty) {
            return $basePrice;
        }

        if ($customerCategory === 'pelanggan pedagang besar') {
            $price = (float) ($product->reseller_besar_price ?? $product->reseller_price ?? 0);

            return $price > 0 ? $price : $basePrice;
        }

        if ($customerCategory === 'pelanggan pedagang kecil') {
            $price = (float) ($product->reseller_kecil_price ?? $product->reseller_price ?? 0);

            return $price > 0 ? $price : $basePrice;
        }

        return $basePrice;
    }

    private function priorityMultiplier(string $priority): float
    {
        return match (strtolower($priority)) {
            'cepat' => 1.15,
            'urgent' => 1.3,
            'vip' => 1.5,
            default => 1.0,
        };
    }

    private function cuttingFee(string $cuttingType): float
    {
        return match (strtolower($cuttingType)) {
            'presisi' => 2500,
            'laser' => 5000,
            default => 0,
        };
    }
}
