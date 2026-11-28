<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\ParkingService;
use Illuminate\Contracts\View\View;

class TicketViewController extends Controller
{
    public function show(string $token, ParkingService $parking): View
    {
        $token = strtoupper(trim($token));
        $ticket = Ticket::with('slot')->where('token', $token)->first();

        return view('tiket.show', [
            'token' => $token,
            'ticket' => $ticket ? $parking->ticketPayload($ticket) : null,
        ]);
    }
}
