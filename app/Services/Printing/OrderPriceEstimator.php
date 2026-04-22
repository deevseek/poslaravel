<?php

namespace App\Services\Printing;

use App\Models\PrintFinishing;
use App\Models\PrintProduct;

class OrderPriceEstimator
{
    public function estimate(array $payload): array
    {
        $qty = max((float) ($payload['qty'] ?? 0), 1);
        $product = isset($payload['product_id']) ? PrintProduct::query()->find($payload['product_id']) : null;
        $finishing = isset($payload['finishing_id']) ? PrintFinishing::query()->find($payload['finishing_id']) : null;

        $basePrice = (float) ($product?->base_price ?? 0);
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
