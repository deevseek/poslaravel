<?php

namespace App\Http\Controllers;

use App\Models\JntAreaMapping;
use App\Services\Jnt\JntShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PosShippingController extends Controller
{
    public function rates(Request $request, JntShipmentService $service): JsonResponse
    {
        $validated = $request->validate([
            'receiver_name'=>'required|string|max:255',
            'receiver_phone'=>['required','string','max:15','regex:/^(\+62|62|0)\d{8,13}$/'],
            'receiver_address'=>'required|string|max:200',
            'receiver_zip'=>'required|string|max:20',
            'mapping_id'=>['required', Rule::exists((new JntAreaMapping())->getConnectionName().'.'.(new JntAreaMapping())->getTable(), 'id')->where('is_active', true)],
            'weight_kg'=>'required|numeric|min:0.1|max:100',
        ]);

        $mapping = JntAreaMapping::where('is_active', true)->findOrFail($validated['mapping_id']);

        try {
            $rates = $service->getRates(['weight_kg'=>$validated['weight_kg'],'dest_area_code'=>$mapping->dest_area_code]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $services = collect($rates['services'])->values()->map(fn($row,$i)=>[
            'id'=>$row['id'] ?? (string) Str::uuid(),
            'code'=>$row['code'] ?? $row['name'] ?? ('JNT-'.$i),
            'name'=>$row['name'] ?? 'J&T',
            'product_type'=>$row['product_type'] ?? $row['productType'] ?? $row['code'] ?? null,
            'cost'=>(float)($row['cost'] ?? 0),
            'etd'=>$row['etd'] ?? null,
            'is_fallback'=>(bool)($row['is_fallback'] ?? false),
            'warning'=>$row['warning'] ?? null,
        ])->all();

        if ($services === []) {
            return response()->json(['message' => 'Tidak ada layanan J&T tersedia untuk rute ini. Periksa product type aktif, mapping area, dan aktivasi layanan J&T.'], 422);
        }

        $isFallback = (bool) ($rates['is_fallback'] ?? collect($services)->contains('is_fallback', true));
        $quote = [
            'id'=>(string) Str::uuid(),
            'expires_at'=>now()->addMinutes(30)->toIso8601String(),
            'destination_code'=>mb_strtoupper((string) $mapping->destination_code),
            'receiver_area'=>mb_strtoupper((string) $mapping->receiver_area),
            'dest_area_code'=>mb_strtoupper((string) $mapping->dest_area_code),
            'send_site_code'=>$rates['request']['sendSiteCode'] ?? null,
            'weight_kg'=>(float)$validated['weight_kg'],
            'services'=>$services,
            'is_fallback'=>$isFallback,
            'warning'=>$isFallback ? ($rates['warning'] ?? 'Tarif J&T API belum aktif, menggunakan ongkir manual sementara.') : null,
        ];
        session(['pos_shipping_quote'=>$quote]);
        return response()->json($quote);
    }
}
