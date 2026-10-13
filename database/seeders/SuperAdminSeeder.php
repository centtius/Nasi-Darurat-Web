<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Isi di .env (jangan di-commit):
     *   SUPERADMIN_EMAIL=...
     *   SUPERADMIN_PASSWORD=...
     *   SUPERADMIN_NAME="Nama Lengkap"
     *   SUPERADMIN_PHONE=+62...
     */
    public function run(): void
    {
        $email = strtolower((string) env('SUPERADMIN_EMAIL'));
        $password = (string) env('SUPERADMIN_PASSWORD');

        if ($email === '' || $password === '') {
            $this->command?->error('Isi SUPERADMIN_EMAIL dan SUPERADMIN_PASSWORD di .env dulu.');

            return;
        }

        DB::transaction(function () use ($email, $password) {
            $now = now();

            DB::table('users')->updateOrInsert(
                ['email' => $email],
                [
                    'password'       => Hash::make($password),
                    'staff_role'     => 'super_admin',
                    'account_status' => 'active',
                    'deleted_at'     => null,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]
            );

            $id = DB::table('users')->where('email', $email)->value('id');

            DB::table('profiles')->updateOrInsert(
                ['user_id' => $id],
                [
                    'full_name'  => env('SUPERADMIN_NAME', 'Super Admin'),
                    'phone'      => env('SUPERADMIN_PHONE', '+620000000000'),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        });
    }
}