<?php

namespace App\Http\Controllers\Api\Print;

use App\Http\Controllers\Controller;
use App\Models\PrintOrder;

class PrintReportController extends Controller
{
    public function index()
    {
        $orders = PrintOrder::query();

        return response()->json([
            'data' => [
                'laporan_produksi' => $orders->count(),
                'laporan_penggunaan_bahan' => (float) $orders->sum('total_material_usage'),
                'laporan_penggunaan_tinta' => (float) $orders->sum('estimated_ink_usage'),
                'laporan_profit_percetakan' => (float) $orders->sum('profit'),
                'laporan_omset_percetakan' => (float) $orders->sum('selling_price'),
            ],
        ]);
    }
}
