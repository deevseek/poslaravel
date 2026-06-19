<?php

namespace App\Http\Controllers;

use App\Services\Shipping\ShippingDepositService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransShippingDepositWebhookController extends Controller
{
    public function __invoke(Request $request, ShippingDepositService $service): JsonResponse
    {
        try { $order = $service->handleMidtransNotification($request->all()); }
        catch (\Throwable $e) { return response()->json(['message'=>$e->getMessage()], 422); }
        return response()->json(['message'=>'ok','order_no'=>$order->order_no,'status'=>$order->status]);
    }
}
