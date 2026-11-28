<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ParkingService;
use Illuminate\Http\JsonResponse;

class SlotController extends Controller
{
    public function index(ParkingService $parking): JsonResponse
    {
        $parking->releaseExpired();

        return response()->json([
            'ok' => true,
            'server_time' => now()->toIso8601String(),
            'summary' => $parking->slotSummary(),
            'slots' => $parking->slotMap(),
        ]);
    }
}
