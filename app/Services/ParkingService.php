<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Setting;
use App\Models\Slot;
use App\Models\Ticket;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParkingService
{
    /** Status seluruh slot untuk peta kios/admin. */
    public function slotMap(): array
    {
        return Slot::orderBy('number')->get()->map(fn (Slot $slot) => [
            'number' => str_pad((string) $slot->number, 2, '0', STR_PAD_LEFT),
            'status' => $slot->status,
            'reserved_until' => $slot->reserved_until?->toIso8601String(),
        ])->all();
    }

    /** Ringkasan jumlah slot tiap status. */
    public function slotSummary(): array
    {
        $slots = Slot::all();

        return [
            'total' => $slots->count(),
            'kosong' => $slots->where('status', 'kosong')->count(),
            'dipesan' => $slots->where('status', 'dipesan')->count(),
            'terisi' => $slots->where('status', 'terisi')->count(),
        ];
    }

    /**
     * Kembalikan slot yang masa pesannya habis (aturan 5 menit pada proposal).
     * Dipanggil scheduler tiap menit dan juga setiap sinkronisasi perangkat.
     */
    public function releaseExpired(): int
    {
        $count = 0;

        $expired = Ticket::where('status', 'dipesan')
            ->where('reserved_until', '<', now())
            ->get();

        foreach ($expired as $ticket) {
            DB::transaction(function () use ($ticket, &$count) {
                $fresh = Ticket::whereKey($ticket->id)->lockForUpdate()->first();

                if (! $fresh || $fresh->status !== 'dipesan') {
                    return;
                }

                $fresh->update(['status' => 'kedaluwarsa']);

                Slot::where('id', $fresh->slot_id)
                    ->where('reserved_by', $fresh->id)
                    ->update([
                        'status' => 'kosong',
                        'reserved_by' => null,
                        'reserved_until' => null,
                    ]);

                $count++;
            });
        }

        // Jaga-jaga bila ada slot "dipesan" tanpa tiket yang masih valid.
        Slot::where('status', 'dipesan')
            ->where('reserved_until', '<', now())
            ->update([
                'status' => 'kosong',
                'reserved_by' => null,
                'reserved_until' => null,
            ]);

        return $count;
    }

    /** Terbitkan tiket + kunci slot yang dipilih pengguna di kios. */
    public function issueTicket(string $slotNumber): Ticket
    {
        $digits = preg_replace('/\D/', '', $slotNumber);
        $slotNumber = str_pad($digits === '' ? '0' : $digits, 2, '0', STR_PAD_LEFT);
        $minutes = max(1, (int) $this->setting('batas_pesan_menit', 5));

        return DB::transaction(function () use ($slotNumber, $minutes) {
            $slot = Slot::where('number', $slotNumber)->lockForUpdate()->first();

            if (! $slot) {
                throw ValidationException::withMessages([
                    'slot' => "Slot $slotNumber tidak ditemukan.",
                ]);
            }

            if ($slot->status !== 'kosong') {
                throw ValidationException::withMessages([
                    'slot' => "Slot $slotNumber tidak tersedia (status: {$slot->status}).",
                ]);
            }

            $ticket = Ticket::create([
                'token' => 'SP'.strtoupper(bin2hex(random_bytes(8))),
                'slot_id' => $slot->id,
                'slot_number' => $slotNumber,
                'entry_at' => now(),
                'status' => 'dipesan',
                'reserved_until' => now()->addMinutes($minutes),
            ]);

            $slot->update([
                'status' => 'dipesan',
                'reserved_by' => $ticket->id,
                'reserved_until' => $ticket->reserved_until,
            ]);

            return $ticket->load('slot');
        });
    }

    /**
     * Ambil satu tiket baru sebagai kandidata pembukaan palang masuk.
     * Hanya dipanggil saat sensor gerbang masuk mendeteksi kendaraan.
     */
    public function takeGateInCandidate(): bool
    {
        $ticket = Ticket::whereIn('status', ['dipesan', 'aktif'])
            ->where('created_at', '>=', now()->subSeconds(90))
            ->whereNull('gate_in_opened_at')
            ->orderByDesc('id')
            ->first();

        if (! $ticket) {
            return false;
        }

        $ticket->update(['gate_in_opened_at' => now()]);

        return true;
    }

    /** Sensor slot mendeteksi kendaraan: aktifkan reservasi / tandai terisi. */
    public function detectSlot(int $index): void
    {
        $number = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
        $slot = Slot::where('number', $number)->first();

        if (! $slot || $slot->status === 'terisi') {
            return;
        }

        DB::transaction(function () use ($slot) {
            $fresh = Slot::whereKey($slot->id)->lockForUpdate()->first();

            if (! $fresh || $fresh->status === 'terisi') {
                return;
            }

            if ($fresh->status === 'dipesan' && $fresh->reserved_by) {
                $ticket = Ticket::whereKey($fresh->reserved_by)->first();

                if ($ticket && $ticket->status === 'dipesan') {
                    $ticket->update([
                        'status' => 'aktif',
                        'entry_at' => now(),
                    ]);
                }
            }

            $fresh->update(['status' => 'terisi']);
        });
    }

    /** Sensor slot kembali kosong. */
    public function clearSlot(int $index): void
    {
        $number = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);

        Slot::where('number', $number)
            ->where('status', 'terisi')
            ->update([
                'status' => 'kosong',
                'reserved_by' => null,
                'reserved_until' => null,
            ]);
    }

    /** Verifikasi QR di gerbang keluar + hitung tarif otomatis. */
    public function scan(string $token): array
    {
        $token = strtoupper(trim($token));
        $ticket = Ticket::with('slot')->where('token', $token)->first();

        if (! $ticket) {
            return $this->scanError('NOT_FOUND', 'QR tidak dikenal. Pastikan token sesuai dengan struk.');
        }

        if ($ticket->qr_scanned_at || $ticket->status === 'lunas') {
            return $this->scanError('USED', 'QR sudah digunakan. Token sekali pakai tidak dapat dipindai ulang.');
        }

        if (in_array($ticket->status, ['kedaluwarsa', 'ditolak'], true)) {
            return $this->scanError('INACTIVE', 'Tiket tidak aktif.');
        }

        if ($ticket->status === 'dipesan') {
            return $this->scanError('NOT_ACTIVE', 'Kendaraan belum terdeteksi masuk ke slot. Tiket belum aktif.');
        }

        if ($ticket->status === 'menunggu_bayar') {
            return $this->scanSuccess($ticket, 'QR valid. Menunggu konfirmasi pembayaran admin.');
        }

        if ($ticket->status === 'aktif') {
            $minutes = max(1, (int) $ticket->entry_at->diffInMinutes(now()));
            $ticket->update([
                'exit_at' => now(),
                'qr_scanned_at' => now(),
                'duration_minutes' => $minutes,
                'amount' => $this->tariff($minutes),
                'status' => 'menunggu_bayar',
            ]);

            return $this->scanSuccess($ticket->fresh('slot'), 'QR valid. Tarif dihitung otomatis dari durasi parkir.');
        }

        return $this->scanError('INVALID', 'Status tiket tidak dikenal.');
    }

    /** Konfirmasi pembayaran oleh admin dan perintahkan palang keluar terbuka. */
    public function confirmPayment(int $id, ?int $adminId = null): Ticket
    {
        return DB::transaction(function () use ($id, $adminId) {
            $ticket = Ticket::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($ticket->status !== 'menunggu_bayar') {
                throw ValidationException::withMessages([
                    'ticket' => 'Tiket ini tidak sedang menunggu pembayaran.',
                ]);
            }

            Payment::create([
                'ticket_id' => $ticket->id,
                'amount' => $ticket->amount ?? 0,
                'method' => 'konfirmasi_admin',
                'paid_by' => $adminId,
                'paid_at' => now(),
            ]);

            $ticket->update([
                'status' => 'lunas',
                'paid_at' => now(),
                'exit_at' => $ticket->exit_at ?? now(),
            ]);

            Slot::where('number', $ticket->slot_number)->update([
                'status' => 'kosong',
                'reserved_by' => null,
                'reserved_until' => null,
            ]);

            Cache::put('smartpark.gate.out.pending', true, now()->addMinutes(10));

            return $ticket->load('slot');
        });
    }

    /** Tarif: jam pertama Rp2.000, setiap jam berikutnya Rp1.000 (dapat diubah admin). */
    public function tariff(int $minutes): int
    {
        $first = (int) $this->setting('tarif_jam_pertama', 2000);
        $next = (int) $this->setting('tarif_jam_berikutnya', 1000);
        $hours = max(1, (int) ceil($minutes / 60));

        return $first + max(0, $hours - 1) * $next;
    }

    public function durationLabel(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours ? $hours.' jam ' : '').($rest || ! $hours ? $rest.' menit' : ''));
    }

    /** Data tiket untuk ditampilkan di API / halaman struk. */
    public function ticketPayload(Ticket $ticket): array
    {
        $duration = $ticket->duration_minutes;

        return [
            'id' => $ticket->id,
            'token' => $ticket->token,
            'slot' => $ticket->slot_number,
            'status' => $ticket->status,
            'status_label' => smartpark_status_label($ticket->status),
            'entry_at' => $ticket->entry_at?->format('Y-m-d H:i:s'),
            'entry_at_label' => $ticket->entry_at?->translatedFormat('d M Y, H:i'),
            'exit_at' => $ticket->exit_at?->format('Y-m-d H:i:s'),
            'paid_at' => $ticket->paid_at?->format('Y-m-d H:i:s'),
            'duration_minutes' => $duration,
            'duration_label' => $duration ? $this->durationLabel($duration) : null,
            'amount' => (int) ($ticket->amount ?? 0),
            'amount_label' => rupiah($ticket->amount ?? 0),
            'route' => $this->routeFor($ticket->slot_number),
        ];
    }

    /** Titik koordinat rute menuju slot (digambar ulang sebagai SVG oleh website). */
    public function routeFor(string|int $slot): array
    {
        $number = (int) $slot;
        $columns = [35, 78, 121, 164];
        $x = $columns[($number - 1) % 4];
        $top = $number <= 4;
        $y = $top ? 38 : 126;
        $laneY = 82;

        return [
            'slot' => str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            'row' => $top ? 'atas' : 'bawah',
            'lane_y' => $laneY,
            'target' => [$x, $y],
            'points' => [[6, $laneY], [$x, $laneY], [$x, $y]],
        ];
    }

    public function tickets(int $limit = 50): array
    {
        return Ticket::with('slot')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (Ticket $ticket) => $this->ticketPayload($ticket))
            ->all();
    }

    public function stats(): array
    {
        return [
            'slots' => $this->slotSummary(),
            'tickets' => [
                'total' => Ticket::count(),
                'today' => Ticket::whereDate('created_at', today())->count(),
                'waiting' => Ticket::where('status', 'menunggu_bayar')->count(),
                'paid' => Ticket::where('status', 'lunas')->count(),
            ],
            'revenue' => [
                'today' => (int) Payment::whereDate('paid_at', today())->sum('amount'),
                'total' => (int) Payment::sum('amount'),
            ],
        ];
    }

    private function setting(string $key, mixed $default = null): mixed
    {
        return Setting::nilai($key, $default);
    }

    private function scanError(string $code, string $message): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'message' => $message,
        ];
    }

    private function scanSuccess(Ticket $ticket, string $message): array
    {
        return [
            'ok' => true,
            'code' => 'OK',
            'message' => $message,
            'ticket' => $this->ticketPayload($ticket),
        ];
    }
}
