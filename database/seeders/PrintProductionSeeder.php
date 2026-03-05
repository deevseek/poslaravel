<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\InkProfile;
use App\Models\PrintMaterial;
use App\Models\PrintOrder;
use App\Models\PrintProduct;
use Illuminate\Database\Seeder;

class PrintProductionSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['name' => 'Banner Outdoor', 'category' => 'banner', 'material_type' => 'flexi', 'ink_type' => 'eco solvent', 'base_price' => 55000, 'minimum_order' => 1],
            ['name' => 'Sticker Vinyl', 'category' => 'sticker', 'material_type' => 'vinyl', 'ink_type' => 'uv', 'base_price' => 85000, 'minimum_order' => 1],
            ['name' => 'Kartu Nama', 'category' => 'kartu nama', 'material_type' => 'artpaper', 'ink_type' => 'offset', 'base_price' => 25000, 'minimum_order' => 100],
        ];

        foreach ($products as $item) {
            PrintProduct::firstOrCreate(['name' => $item['name']], $item + ['is_active' => true]);
        }

        PrintMaterial::firstOrCreate(['name' => 'Flexi China 280gsm'], [
            'material_type' => 'flexi',
            'width_cm' => 160,
            'stock_qty' => 250,
            'unit' => 'meter',
            'cost_per_unit' => 18000,
        ]);

        PrintMaterial::firstOrCreate(['name' => 'Artpaper A3'], [
            'material_type' => 'artpaper',
            'width_cm' => 29.7,
            'length_cm' => 42,
            'stock_qty' => 500,
            'unit' => 'lembar',
            'cost_per_unit' => 2500,
        ]);

        InkProfile::firstOrCreate(['printer_type' => 'Epson DX5', 'ink_type' => 'eco solvent'], [
            'ink_ml_per_m2' => 12,
            'cost_per_ml' => 220,
        ]);

        $customer = Customer::query()->first();
        $printProduct = PrintProduct::first();
        if ($customer && $printProduct) {
            PrintOrder::firstOrCreate(['order_number' => 'PRN-DEMO-0001'], [
                'customer_id' => $customer->id,
                'product_id' => $printProduct->id,
                'width' => 100,
                'height' => 50,
                'unit' => 'cm',
                'qty' => 2,
                'status' => PrintOrder::STATUS_DESIGN,
                'total_area' => 1,
                'total_material_usage' => 0.625,
                'estimated_ink_usage' => 12,
                'material_cost' => 11250,
                'ink_cost' => 2640,
                'finishing_cost' => 5000,
                'operator_cost' => 10000,
                'production_cost' => 28890,
                'selling_price' => 65000,
                'profit' => 36110,
            ]);
        }
    }
}
