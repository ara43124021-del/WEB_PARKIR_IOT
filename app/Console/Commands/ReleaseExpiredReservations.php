<?php

namespace App\Console\Commands;

use App\Services\ParkingService;
use Illuminate\Console\Command;

class ReleaseExpiredReservations extends Command
{
    protected $signature = 'smartpark:release-expired';

    protected $description = 'Mengembalikan slot yang masa pesannya habis menjadi kosong';

    public function handle(ParkingService $parking): int
    {
        $count = $parking->releaseExpired();
        $this->info("Selesai. {$count} slot dikembalikan menjadi kosong.");

        return self::SUCCESS;
    }
}
