<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'settings' => Setting::orderBy('id')->get()->pluck('value', 'key')->all(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tarif_jam_pertama' => 'required|numeric|min:0|max:1000000',
            'tarif_jam_berikutnya' => 'required|numeric|min:0|max:1000000',
            'batas_pesan_menit' => 'required|integer|min:1|max:60',
        ]);

        $labels = [
            'tarif_jam_pertama' => 'Tarif jam pertama (Rp)',
            'tarif_jam_berikutnya' => 'Tarif setiap jam berikutnya (Rp)',
            'batas_pesan_menit' => 'Batas waktu pesan slot (menit)',
        ];

        foreach ($data as $key => $value) {
            Setting::simpan($key, $value, $labels[$key], 'tarif');
        }

        return response()->json([
            'ok' => true,
            'message' => 'Pengaturan berhasil disimpan.',
            'settings' => Setting::orderBy('id')->get()->pluck('value', 'key')->all(),
        ]);
    }
}
