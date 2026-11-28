<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ParkingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExitController extends Controller
{
    public function scan(Request $request, ParkingService $parking): JsonResponse
    {
        $data = $request->validate([
            'token' => 'required|string|max:64',
        ]);

        return response()->json($parking->scan($data['token']));
    }
}
