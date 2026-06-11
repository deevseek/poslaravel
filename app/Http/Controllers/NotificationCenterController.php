<?php

namespace App\Http\Controllers;

use App\Services\NotificationCenterService;
use Illuminate\Http\JsonResponse;

class NotificationCenterController extends Controller
{
    public function index(NotificationCenterService $notificationCenter): JsonResponse
    {
        return response()->json($notificationCenter->summary());
    }
}
