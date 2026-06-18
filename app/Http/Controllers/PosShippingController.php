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
        $validated = $request->validate(['receiver_name'=>'required|string|max:255','receiver_phone'=>'required|string|max:50','receiver_address'=>'required|string|max:200','receiver_zip'=>'nullable|string|max:20','mapping_id'=>['required', Rule::exists((new JntAreaMapping())->getConnectionName().'.'.(new JntAreaMapping())->getTable(), 'id')->where('is_active', true)],'weight_kg'=>'required|numeric|min:0.1|max:100']);
        $mapping = JntAreaMapping::where('is_active', true)->findOrFail($validated['mapping_id']);
        $rates = $service->getRates(['weight_kg'=>$validated['weight_kg'],'send_site_code'=>$mapping->send_site_code,'dest_area_code'=>$mapping->dest_area_code]);
        $services = collect($rates['services'])->values()->map(fn($row,$i)=>['id'=>(string) Str::uuid(),'code'=>$row['code'] ?? $row['name'] ?? ('JNT-'.$i),'name'=>$row['name'] ?? 'J&T','cost'=>(float)($row['cost'] ?? 0),'etd'=>$row['etd'] ?? null])->all();
        $quote = ['id'=>(string) Str::uuid(),'expires_at'=>now()->addMinutes(30)->toIso8601String(),'destination_code'=>$mapping->destination_code,'receiver_area'=>$mapping->receiver_area,'dest_area_code'=>$mapping->dest_area_code,'send_site_code'=>$rates['request']['sendSiteCode'] ?? null,'weight_kg'=>(float)$validated['weight_kg'],'services'=>$services];
        session(['pos_shipping_quote'=>$quote]);
        return response()->json($quote);
    }
}
