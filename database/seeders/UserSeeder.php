<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@smartpark.test'],
            [
                'name' => 'Admin SmartPark',
                'password' => Hash::make('smartpark2026'),
                'email_verified_at' => now(),
            ]
        );
    }
}
