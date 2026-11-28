<?php

namespace App\Http\Controllers;

use App\Services\ParkingService;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(ParkingService $parking): View
    {
        return view('home.index', [
            'stats' => $parking->stats(),
            'slots' => $parking->slotMap(),
            'settings' => \App\Models\Setting::orderBy('id')->get()->pluck('value', 'key')->all(),
        ]);
    }
}
