<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ParkingService;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    public function index(ParkingService $parking): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'stats' => $parking->stats(),
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
