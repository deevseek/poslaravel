<?php

namespace App\Http\Controllers\Api\Print;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PrintProductionController;
use App\Models\PrintOrder;
use Illuminate\Http\Request;

class PrintOrderController extends Controller
{
    public function index()
    {
        return response()->json(['data' => PrintOrder::with(['customer', 'product', 'material', 'inkProfile'])->latest()->paginate(15)]);
    }

    public function store(Request $request, PrintProductionController $printProductionController)
    {
        $printProductionController->storeOrder($request);

        return response()->json(['message' => 'Order created.'], 201);
    }
}
