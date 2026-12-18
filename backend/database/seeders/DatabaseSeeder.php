<?php

namespace Database\Seeders;

use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\Posisi;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            RoleAccountSeeder::class,
        ]);

        // 1. Akun Karyawan demo (Super Admin & role HR sudah dibuat oleh RoleAccountSeeder)
        $dept = Departemen::firstOrCreate(['nama' => 'Human Resources']);

        Posisi::firstOrCreate(['nama' => 'Staff']);

        $karyawanUser = User::firstOrCreate(
            ['email' => 'karyawan@donlim.com'],
            [
                'name' => 'Karyawan Demo Donlim',
                'password' => Hash::make('password123'),
            ]
        );

        $karyawan = Karyawan::firstOrCreate(
            ['nik' => 'KRY0001'],
            [
                'user_id' => $karyawanUser->id,
                'departemen_id' => $dept->id,
                'posisi' => 'Staff',
                'role' => 'Karyawan',
            ]
        );
        $karyawan->syncUserRole();
    }
}
