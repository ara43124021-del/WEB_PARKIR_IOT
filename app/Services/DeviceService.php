<?php

namespace App\Services;

use App\Models\DeviceLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Request;

class DeviceService
{
    public function __construct(private ParkingService $parking)
    {
    }

    /**
     * Terima status 10 sensor dari Arduino (melalui ESP8266) dan balas perintah palang.
     * Format payload: { device, slots: [8 nilai], gate_in, gate_out }
     * Nilai 1/true = sensor LOW = kendaraan terdeteksi.
     */
    public function sync(array $payload): array
    {
        $this->parking->releaseExpired();

        $rawSlots = $payload['slots'] ?? [];

        for ($index = 0; $index < 8; $index++) {
            $value = $rawSlots[$index]
                ?? $rawSlots[str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)]
                ?? false;

            if ($this->detected($value)) {
                $this->parking->detectSlot($index);
            } else {
                $this->parking->clearSlot($index);
            }
        }

        $gateIn = $this->detected($payload['gate_in'] ?? false);
        $gateOut = $this->detected($payload['gate_out'] ?? false);

        $candidate = $gateIn ? $this->parking->takeGateInCandidate() : false;
        $commandIn = $this->command('in', $gateIn, $candidate);

        $pendingOut = (bool) Cache::get('smartpark.gate.out.pending', false);
        $commandOut = $this->command('out', $gateOut, $pendingOut);

        if ($commandOut === 'close') {
            Cache::forget('smartpark.gate.out.pending');
        }

        $response = [
            'ok' => true,
            'server_time' => now()->toIso8601String(),
            'command' => [
                'in' => $commandIn,
                'out' => $commandOut,
            ],
            'gate' => [
                'in' => $gateIn,
                'out' => $gateOut,
            ],
            'slots' => array_map(
                fn (array $slot) => $slot['status'],
                $this->parking->slotMap()
            ),
        ];

        DeviceLog::create([
            'payload' => $payload,
            'response' => $response,
            'ip' => Request::ip(),
            'created_at' => now(),
        ]);

        return $response;
    }

    public function status(): array
    {
        $last = DeviceLog::latest()->first();

        return [
            'ok' => true,
            'online' => (bool) ($last?->created_at?->greaterThan(now()->subSeconds(10)) ?? false),
            'last_sync' => $last?->created_at?->toIso8601String(),
            'last_sync_label' => $last?->created_at?->translatedFormat('d M Y, H:i:s'),
            'gate' => [
                'in' => (bool) Cache::get('smartpark.gate.in.open', false) ? 'open' : 'close',
                'out' => (bool) Cache::get('smartpark.gate.out.open', false) ? 'open' : 'close',
            ],
            'pending_out' => (bool) Cache::get('smartpark.gate.out.pending', false),
            'wifi_ssid' => (string) (smartpark_setting('wifi_ssid', 'SmartPark-IoT')),
        ];
    }

    private function detected(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value === 1;
        }

        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'low', 'on', 'yes'], true);
        }

        return false;
    }

    private function command(string $side, bool $detected, bool $permission): string
    {
        $key = 'smartpark.gate.'.$side.'.open';
        $open = (bool) Cache::get($key, false);

        if ($permission && $detected && ! $open) {
            Cache::put($key, true, now()->addMinutes(5));
            $open = true;
        }

        if (! $detected && $open) {
            Cache::put($key, false, now()->addMinutes(5));
            $open = false;
        }

        return $open ? 'open' : 'close';
    }
}
