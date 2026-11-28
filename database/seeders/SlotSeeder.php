<?php

namespace Database\Seeders;

use App\Models\Slot;
use Illuminate\Database\Seeder;

class SlotSeeder extends Seeder
{
    public function run(): void
    {
        for ($number = 1; $number <= 8; $number++) {
            Slot::updateOrCreate(
                ['number' => str_pad((string) $number, 2, '0', STR_PAD_LEFT)],
                ['status' => 'kosong', 'reserved_by' => null, 'reserved_until' => null]
            );
        }
    }
}
