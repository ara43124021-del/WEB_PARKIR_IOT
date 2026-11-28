<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\ParkingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(private ParkingService $parking)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'tickets' => $this->parking->tickets(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slot' => 'required|string|max:2',
        ]);

        $ticket = $this->parking->issueTicket($data['slot']);

        return response()->json([
            'ok' => true,
            'message' => "Slot {$ticket->slot_number} berhasil dipesan. Selesaikan pembayaran di gerbang keluar.",
            'ticket' => $this->parking->ticketPayload($ticket),
        ], 201);
    }

    public function show(string $token): JsonResponse
    {
        $ticket = Ticket::with('slot')->where('token', strtoupper(trim($token)))->first();

        if (! $ticket) {
            return response()->json([
                'ok' => false,
                'message' => 'Tiket tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'ticket' => $this->parking->ticketPayload($ticket),
        ]);
    }

    public function pay(Request $request, int $id): JsonResponse
    {
        $ticket = $this->parking->confirmPayment($id, $request->user()?->id);

        return response()->json([
            'ok' => true,
            'message' => 'Pembayaran dikonfirmasi. Perintah buka palang keluar telah dikirim.',
            'ticket' => $this->parking->ticketPayload($ticket),
        ]);
    }
}
