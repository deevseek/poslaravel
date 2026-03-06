<?php

namespace App\Services\PrintProduction;

use App\Models\InkProfile;
use App\Models\PrintMaterial;
use App\Models\PrintProductComponent;
use Illuminate\Support\Collection;

class PrintCalculationService
{
    public function calculateOrderMetrics(
        float $widthCm,
        float $heightCm,
        int $qty,
        ?PrintMaterial $material,
        ?InkProfile $inkProfile,
        float $finishingCost,
        float $operatorCost,
        float $sellingPrice
    ): array {
        $areaM2 = $this->areaM2FromCm($widthCm, $heightCm, $qty);
        $materialUsage = $this->materialLengthNeeded($areaM2, $material);
        $materialCost = round($materialUsage * (float) ($material?->cost_per_unit ?? 0), 2);

        $ink = $this->inkUsage($areaM2, $inkProfile);
        $productionCost = $this->productionCost($materialCost, $ink['ink_cost'], 0, $finishingCost, $operatorCost);

        return [
            'area_m2' => $areaM2,
            'material_usage' => $materialUsage,
            'ink_usage' => $ink['ink_usage'],
            'material_cost' => $materialCost,
            'ink_cost' => $ink['ink_cost'],
            'inventory_cost' => 0,
            'finishing_cost' => round($finishingCost, 2),
            'operator_cost' => round($operatorCost, 2),
            'production_cost' => $productionCost,
            'selling_price' => round($sellingPrice, 2),
            'profit' => round($sellingPrice - $productionCost, 2),
        ];
    }

    public function calculateBomComponentCosts(Collection $components, int $qty): array
    {
        $details = $components->map(function (PrintProductComponent $component) use ($qty): array {
            $requiredQty = round((float) $component->quantity * $qty, 4);
            $unitCost = (float) $component->cost;

            if ($component->component_type === PrintProductComponent::TYPE_MATERIAL && $component->material) {
                $unitCost = (float) $component->material->cost_per_unit;
            }

            return [
                'component' => $component,
                'quantity' => $requiredQty,
                'unit_cost' => round($unitCost, 2),
                'total_cost' => round($requiredQty * $unitCost, 2),
            ];
        });

        $materialCost = (float) $details->where('component.component_type', PrintProductComponent::TYPE_MATERIAL)->sum('total_cost');
        $finishingCost = (float) $details->where('component.component_type', PrintProductComponent::TYPE_FINISHING)->sum('total_cost');
        $inventoryCost = (float) $details->where('component.component_type', PrintProductComponent::TYPE_INVENTORY)->sum('total_cost');

        return [
            'details' => $details->values()->all(),
            'material_cost' => round($materialCost, 2),
            'finishing_cost' => round($finishingCost, 2),
            'inventory_cost' => round($inventoryCost, 2),
        ];
    }

    public function areaM2(float $width, float $height, string $unit, int $qty): float
    {
        [$widthCm, $heightCm] = $this->toCentimeters($width, $height, $unit);

        return $this->areaM2FromCm($widthCm, $heightCm, $qty);
    }

    public function areaM2FromCm(float $widthCm, float $heightCm, int $qty): float
    {
        return round(($widthCm / 100) * ($heightCm / 100) * $qty, 4);
    }

    public function materialLengthNeeded(float $areaM2, ?PrintMaterial $material): float
    {
        if (! $material || ! $material->width_cm) {
            return 0;
        }

        $rollWidthMeter = (float) $material->width_cm / 100;
        if ($rollWidthMeter <= 0) {
            return 0;
        }

        return round($areaM2 / $rollWidthMeter, 4);
    }

    public function simpleNesting(float $sheetWidthCm, float $sheetHeightCm, float $itemWidthCm, float $itemHeightCm): array
    {
        if ($itemWidthCm <= 0 || $itemHeightCm <= 0) {
            return ['items_per_row' => 0, 'items_per_col' => 0, 'total_per_sheet' => 0];
        }

        $itemsPerRow = (int) floor($sheetWidthCm / $itemWidthCm);
        $itemsPerCol = (int) floor($sheetHeightCm / $itemHeightCm);

        return [
            'items_per_row' => $itemsPerRow,
            'items_per_col' => $itemsPerCol,
            'total_per_sheet' => $itemsPerRow * $itemsPerCol,
        ];
    }

    public function inkUsage(float $areaM2, ?InkProfile $inkProfile): array
    {
        if (! $inkProfile) {
            return ['ink_usage' => 0, 'ink_cost' => 0];
        }

        $usage = round($areaM2 * (float) $inkProfile->ink_ml_per_m2, 4);
        $cost = round($usage * (float) $inkProfile->cost_per_ml, 2);

        return [
            'ink_usage' => $usage,
            'ink_cost' => $cost,
        ];
    }

    public function productionCost(float $materialCost, float $inkCost, float $inventoryCost, float $finishingCost, float $operatorCost): float
    {
        return round($materialCost + $inkCost + $inventoryCost + $finishingCost + $operatorCost, 2);
    }

    public function suggestedSellingPrice(float $productionCost, float $markupPercent, float $minimumProfit = 0): float
    {
        $markupPercent = max(0, $markupPercent);
        $minimumProfit = max(0, $minimumProfit);

        $priceWithMarkup = $productionCost + ($productionCost * ($markupPercent / 100));
        $priceWithMinimumProfit = $productionCost + $minimumProfit;

        return round(max($priceWithMarkup, $priceWithMinimumProfit), 2);
    }

    private function toCentimeters(float $width, float $height, string $unit): array
    {
        return match ($unit) {
            'mm' => [$width / 10, $height / 10],
            'm' => [$width * 100, $height * 100],
            default => [$width, $height],
        };
    }
}
