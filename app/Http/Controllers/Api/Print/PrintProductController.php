<?php

namespace App\Http\Controllers\Api\Print;

use App\Http\Controllers\Controller;
use App\Models\PrintProduct;
use Illuminate\Http\Request;

class PrintProductController extends Controller
{
    public function index()
    {
        return response()->json(['data' => PrintProduct::latest()->paginate(15)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'material_type' => ['nullable', 'string', 'max:255'],
            'ink_type' => ['nullable', 'string', 'max:255'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'minimum_order' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return response()->json(['data' => PrintProduct::create($data)], 201);
    }
}
