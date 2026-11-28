<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['tarif_jam_pertama', '2000', 'Tarif jam pertama (Rp)', 'tarif'],
            ['tarif_jam_berikutnya', '1000', 'Tarif setiap jam berikutnya (Rp)', 'tarif'],
            ['batas_pesan_menit', '5', 'Batas waktu pesan slot (menit)', 'waktu'],
            ['nama_area', 'SmartPark', 'Nama area parkir', 'umum'],
            ['wifi_ssid', 'SmartPark-IoT', 'SSID Wi-Fi lokal ESP8266', 'perangkat'],
            ['lokasi', 'Politeknik Negeri Semarang', 'Lokasi maket / area parkir', 'umum'],
        ];

        foreach ($settings as [$key, $value, $label, $group]) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'label' => $label, 'group' => $group]
            );
        }
    }
}
