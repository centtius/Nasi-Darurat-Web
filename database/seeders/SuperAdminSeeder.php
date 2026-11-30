<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower((string) env('SUPERADMIN_EMAIL'));
        $password = (string) env('SUPERADMIN_PASSWORD');
        $name = trim((string) env('SUPERADMIN_NAME'));
        $phone = trim((string) env('SUPERADMIN_PHONE'));

        if ($email === '' || $password === '') {
            $this->command?->error('Isi SUPERADMIN_EMAIL dan SUPERADMIN_PASSWORD di .env dulu.');

            return;
        }

        if ($name === '') {
            $name = 'Super Admin';
        }

        if ($phone === '') {
            $phone = '-';
        }

        DB::transaction(function () use ($email, $password, $name, $phone) {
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
                    'full_name'  => $name,
                    'phone'      => $phone,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        });
    }
}