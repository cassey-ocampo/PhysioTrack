<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'abdul.mohammad@physiotrack.local'],
            [
                'name' => 'Abdul Mohammad',
                'password' => Hash::make('Password123!'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'marian.suba@outlook.com'],
            [
                'name' => 'Marian Suba',
                'password' => Hash::make('MicrosoftPass123!'),
            ]
        );
    }
}