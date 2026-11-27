<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Admin Account
        User::updateOrCreate(
            ['email' => 'admin@bps.go.id'],
            [
                'name' => 'Dr. Ahmad Subagyo',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'instansi' => 'BPS Provinsi Gorontalo',
                'email_verified_at' => now(),
            ]
        );

        // Petugas Pemeriksa (Reviewer) Account
        User::updateOrCreate(
            ['email' => 'reviewer@bps.go.id'],
            [
                'name' => 'Siti Rahmawati, S.Stat',
                'password' => Hash::make('password'),
                'role' => 'reviewer',
                'instansi' => 'Tim Standardisasi BPS',
                'email_verified_at' => now(),
            ]
        );

        // Pihak Pengaju (Applicant) Account
        User::updateOrCreate(
            ['email' => 'pengaju@bps.go.id'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => 'applicant',
                'instansi' => 'Dinas Kominfo Gorontalo',
                'email_verified_at' => now(),
            ]
        );

        // Default Test User
        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'instansi' => 'BPS RI',
                'email_verified_at' => now(),
            ]
        );

        // Seed 167 Aturan Publikasi BPS & Modulnya
        $this->call(InspectionRuleSeeder::class);
    }
}
