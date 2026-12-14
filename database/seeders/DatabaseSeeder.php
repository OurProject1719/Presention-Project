<?php

namespace Database\Seeders;

use App\Models\OfficeSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        OfficeSetting::updateOrCreate(
            ['id' => 1],
            [
                'office_name' => 'Kantor Pusat',
                'latitude' => -7.75960000,
                'longitude' => 110.40900000,
                'radius_meters' => 50,
                'clock_in_time' => '08:00:00',
                'clock_out_time' => '17:00:00',
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@kantor.com'],
            [
                'nip' => 'ADM001',
                'name' => 'Admin HRD',
                'role' => 'admin',
                'position' => 'HR Manager',
                'password' => Hash::make('password'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'budi@kantor.com'],
            [
                'nip' => 'KRY001',
                'name' => 'Budi Santoso',
                'role' => 'karyawan',
                'position' => 'Staff Operasional',
                'password' => Hash::make('password'),
            ]
        );
    }
}