<?php

namespace App\Http\Controllers;

use App\Services\ParkingService;
use Illuminate\Contracts\View\View;

class KioskController extends Controller
{
    public function index(ParkingService $parking): View
    {
        $parking->releaseExpired();

        return view('kiosk.index', [
            'slots' => $parking->slotMap(),
            'summary' => $parking->slotSummary(),
            'settings' => \App\Models\Setting::orderBy('id')->get()->pluck('value', 'key')->all(),
        ]);
    }
}
