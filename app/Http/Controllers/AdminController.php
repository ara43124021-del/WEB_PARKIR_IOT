<?php

namespace App\Http\Controllers;

use App\Services\DeviceService;
use App\Services\ParkingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Redirect;

class AdminController extends Controller
{
    public function dashboard(ParkingService $parking, DeviceService $device): View
    {
        return view('admin.dashboard', [
            'stats' => $parking->stats(),
            'tickets' => $parking->tickets(8),
            'slots' => $parking->slotMap(),
            'device' => $device->status(),
        ]);
    }

    public function tickets(ParkingService $parking): View
    {
        return view('admin.tickets', [
            'tickets' => $parking->tickets(100),
        ]);
    }

    public function settings(): View
    {
        return view('admin.settings', [
            'settings' => \App\Models\Setting::orderBy('id')->get()->pluck('value', 'key')->all(),
        ]);
    }
}
