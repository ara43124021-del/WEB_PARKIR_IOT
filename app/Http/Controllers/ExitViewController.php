<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ExitViewController extends Controller
{
    public function index(Request $request): View
    {
        return view('keluar.index', [
            'token' => $request->query('token', ''),
        ]);
    }
}
