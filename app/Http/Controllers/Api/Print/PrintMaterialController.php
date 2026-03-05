<?php

namespace App\Http\Controllers\Api\Print;

use App\Http\Controllers\Controller;
use App\Models\PrintMaterial;
use Illuminate\Http\Request;

class PrintMaterialController extends Controller
{
    public function index()
    {
        return response()->json(['data' => PrintMaterial::with(['supplier', 'inventoryProduct'])->latest()->paginate(15)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'material_type' => ['required', 'string', 'max:255'],
            'width_cm' => ['nullable', 'numeric', 'min:0'],
            'length_cm' => ['nullable', 'numeric', 'min:0'],
            'stock_qty' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'in:meter,lembar,roll'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'inventory_product_id' => ['nullable', 'exists:products,id'],
        ]);

        return response()->json(['data' => PrintMaterial::create($data)], 201);
    }
}
