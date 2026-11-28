<?php

namespace Tests\Feature;

use App\Models\Slot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartParkApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_kios_dapat_dibuka(): void
    {
        $this->get('/kios')->assertOk()->assertSee('SmartPark');
    }

    public function test_kios_menampilkan_status_slot_dengan_label_yang_jelas(): void
    {
        $this->seed(\Database\Seeders\SlotSeeder::class);
        Slot::where('number', '02')->update(['status' => 'dipesan']);
        Slot::where('number', '03')->update(['status' => 'terisi']);

        $this->get('/kios')
            ->assertOk()
            ->assertSee('public-site page-kios', false)
            ->assertSee('class="slot slot-kosong"', false)
            ->assertSee('class="slot slot-dipesan"', false)
            ->assertSee('class="slot slot-terisi"', false)
            ->assertSee('Kosong · Pilih')
            ->assertSee('Dipesan')
            ->assertSee('Penuh')
            ->assertDontSee('Occupancy');
    }

    public function test_beranda_menampilkan_tampilan_ringkas_dan_tombol_parkir(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Parkir nyaman,')
            ->assertSee('Cari tempat parkir')
            ->assertDontSee('ALUR SISTEM');
    }

    public function test_beranda_preview_mengikuti_status_slot_terkini(): void
    {
        $this->seed(\Database\Seeders\SlotSeeder::class);
        Slot::where('number', '02')->update(['status' => 'dipesan']);
        Slot::where('number', '03')->update(['status' => 'terisi']);

        $this->get('/')
            ->assertOk()
            ->assertSee('mini-slot reserved', false)
            ->assertSee('mini-slot occupied', false);
    }

    public function test_logout_mengakhiri_sesi_dan_mengarahkan_ke_beranda(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_api_slots_mengembalikan_delapan_slot(): void
    {
        $this->seed(\Database\Seeders\SlotSeeder::class);

        $this->getJson('/api/slots')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(8, 'slots');
    }

    public function test_pemesanan_slot_menerbitkan_token(): void
    {
        $this->seed(\Database\Seeders\SlotSeeder::class);

        $response = $this->postJson('/api/tickets', ['slot' => '03']);

        $response->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('ticket.slot', '03');

        $this->assertMatchesRegularExpression('/^SP[A-F0-9]{16}$/', $response->json('ticket.token'));
        $this->assertEquals('dipesan', Slot::where('number', '03')->first()->status);
    }

    public function test_qr_sudah_dipakai_ditolak(): void
    {
        $this->seed(\Database\Seeders\SlotSeeder::class);

        $token = $this->postJson('/api/tickets', ['slot' => '01'])->json('ticket.token');

        $this->postJson('/api/device/sync', [
            'slots' => [1, 0, 0, 0, 0, 0, 0, 0],
            'gate_in' => false,
            'gate_out' => false,
        ])->assertOk();

        $first = $this->postJson('/api/exit/scan', ['token' => $token]);
        $first->assertOk()->assertJsonPath('ok', true);

        $second = $this->postJson('/api/exit/scan', ['token' => $token]);
        $second->assertOk()->assertJsonPath('ok', false)->assertJsonPath('code', 'USED');
    }

    public function test_status_perangkat_menampilkan_waktu_sinkron(): void
    {
        $this->seed(\Database\Seeders\SlotSeeder::class);

        $this->postJson('/api/device/sync', [
            'device' => 'arduino-01',
            'slots' => [0, 0, 0, 0, 0, 0, 0, 0],
            'gate_in' => false,
            'gate_out' => false,
        ])->assertOk();

        $this->getJson('/api/device/status')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('online', true)
            ->assertJsonPath('wifi_ssid', 'SmartPark-IoT')
            ->assertJsonStructure(['last_sync', 'last_sync_label']);
    }
}
