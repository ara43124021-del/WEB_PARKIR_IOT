<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DeviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function sync(Request $request, DeviceService $service): JsonResponse
    {
        $payload = $request->validate([
            'device' => 'sometimes|string|max:64',
            'slots' => 'sometimes|array|max:8',
            'slots.*' => 'nullable',
            'gate_in' => 'nullable',
            'gate_out' => 'nullable',
        ]);

        return response()->json($service->sync($payload));
    }

    public function status(DeviceService $service): JsonResponse
    {
        return response()->json($service->status());
    }
}
