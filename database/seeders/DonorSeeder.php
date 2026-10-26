<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DonorSeeder extends Seeder
{
    private const DOMAIN = 'donatur.test';
    private const PASSWORD = 'password';

    private ?int $adminId = null;
    private ?int $destId = null;
    private bool $donationFailed = false;
    private int $donationCount = 0;

    public function run(): void
    {
        $this->cleanup();

        $hash = Hash::make(self::PASSWORD);
        $this->adminId = DB::table('users')->where('staff_role', 'super_admin')->value('id');
        $this->destId = Schema::hasTable('payment_destinations')
            ? DB::table('payment_destinations')->orderBy('id')->value('id')
            : null;

        $donors = [
            ['Hendra Wijaya',                   'hendra.wijaya',   '+62 812-9876-5432', 'active',  200, [[150, 2500000], [120, 3000000], [95, 3500000], [35, 3500000]]],
            ['Dr. Ratna Kusuma',                'ratna.kusuma',    '+62 811-2345-6789', 'active',  260, [[210, 1000000], [150, 1500000], ['m2', 2000000], ['m1', 2000000], ['m0', 2500000]]],
            ['PT Berkah Pangan Nusantara',      'berkah.pangan',   '+62 21-5544-3322',  'active',  300, [['m2', 2500000], ['m1', 2500000], ['m0', 3000000]]],
            ['Maya Indah',                      'maya.indah',      '+62 856-1122-3344', 'active',  12,  [[9, 100000], [3, 250000]]],
            ['Kevin Pratama',                   'kevin.pratama',   '+62 813-7788-9900', 'active',  180, [[100, 2000000], [45, 2500000], [1, 750000, 'pending_review']]],
            ['Yayasan Peduli Sesama',           'peduli.sesama',   '+62 22-7201-9988',  'active',  320, [[220, 1500000], [190, 1500000], [160, 2000000], ['m2', 2500000], ['m1', 2500000], ['m0', 3000000]]],
            ['Anita Wulandari',                 'anita.wulandari', '+62 818-3300-4411', 'active',  95,  [[20, 500000], [2, 500000, 'pending_review']]],
            ['Budi Hartono',                    'budi.hartono',    '+62 821-7700-5522', 'active',  400, [[220, 1000000], [190, 1000000]]],
            ['Clara Tan',                       'clara.tan',       '+62 877-5566-1133', 'active',  240, [['m2', 750000], ['m1', 750000], ['m0', 1000000], [1, 300000, 'pending_review']]],
            ['Fajar Nugroho',                   'fajar.nugroho',   '+62 852-6677-2200', 'active',  5,   [[3, 200000]]],
            ['Sri Wahyuni',                     'sri.wahyuni',     '+62 819-2200-7733', 'active',  210, []],
            ['Komunitas Berbagi Kebon Jeruk',   'berbagi.kj',      '+62 21-8890-1122',  'active',  150, [[110, 1000000], [60, 1500000]]],
            ['Indra Kurniawan',                 'indra.kurniawan', '+62 838-9900-1144', 'blocked', 170, [[160, 1500000], [70, 1500000]]],
            ['UD Sembako Barokah',              'sembako.barokah', '+62 815-4433-6677', 'active',  280, [[200, 1000000], ['m2', 1500000], ['m1', 1500000], ['m0', 1500000]]],
        ];

        foreach ($donors as [$name, $local, $phone, $status, $approvedAgo, $donations]) {
            $approvedAt = now()->subDays($approvedAgo)->setTime(10, 0);
            $uid = $this->createUser($hash, $local, $name, $phone, $status, $approvedAt->copy()->subDays(2));

            $this->insertRow('donor_applications', [
                'user_id'      => $uid,
                'status'       => 'approved',
                'submitted_at' => $approvedAt->copy()->subDay(),
                'reviewed_by'  => $this->adminId,
                'reviewed_at'  => $approvedAt,
                'created_at'   => $approvedAt->copy()->subDay(),
                'updated_at'   => $approvedAt,
            ]);

            foreach ($donations as $row) {
                $this->createDonation($uid, $row[0], $row[1], $row[2] ?? 'confirmed');
            }
        }

        // Pendaftar donatur yang masih menunggu persetujuan (muncul di kartu "Menunggu Verifikasi")
        foreach ([['Wahyu Setiawan', 'wahyu.setiawan', '+62 819-8800-6611'], ['Lia Permatasari', 'lia.permatasari', '+62 838-4411-9955']] as [$name, $local, $phone]) {
            $at = now()->subDays(2)->setTime(9, 0);
            $uid = $this->createUser($hash, $local, $name, $phone, 'active', $at->copy()->subDay());
            $this->insertRow('donor_applications', [
                'user_id'      => $uid,
                'status'       => 'pending',
                'submitted_at' => $at,
                'created_at'   => $at,
                'updated_at'   => $at,
            ]);
        }

        $this->command?->info('Selesai: ' . count($donors) . ' donatur disetujui, 2 pendaftar menunggu, ' . $this->donationCount . ' donasi dibuat. Kata sandi: ' . self::PASSWORD);
    }

    // ---------------------------------------------------------------- helper

    private function cleanup(): void
    {
        $ids = DB::table('users')->where('email', 'like', '%@' . self::DOMAIN)->pluck('id')->all();
        if (! $ids) {
            return;
        }

        foreach ([['donations', 'donor_id'], ['donor_applications', 'user_id'], ['admin_case_actions', 'user_id'], ['profiles', 'user_id']] as [$table, $col]) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn($col, $ids)->delete();
            }
        }
        DB::table('users')->whereIn('id', $ids)->delete();
    }

    private function createUser(string $hash, string $local, string $name, string $phone, string $status, Carbon $at): int
    {
        $id = DB::table('users')->insertGetId([
            'email'             => $local . '@' . self::DOMAIN,
            'password'          => $hash,
            'staff_role'        => null,
            'account_status'    => $status,
            'email_verified_at' => $at,
            'created_at'        => $at,
            'updated_at'        => $at,
        ]);

        DB::table('profiles')->insert([
            'user_id'    => $id,
            'full_name'  => $name,
            'phone'      => $phone,
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        return $id;
    }

    private function when(int|string $w): Carbon
    {
        if (is_int($w)) {
            return now()->subDays($w)->setTime(rand(8, 17), rand(0, 59));
        }

        $k = (int) substr($w, 1);
        $d = now()->startOfMonth()->subMonthsNoOverflow($k)->addDays(8 + $k * 2)->setTime(10, 0);

        return $d->isFuture() ? now()->subHours(3 + $k) : $d;
    }

    private function createDonation(int $donorId, int|string $when, int $amount, string $status): void
    {
        if ($this->donationFailed) {
            return;
        }

        $at = $this->when($when);

        try {
            $this->insertRow('donations', [
                'donor_id'               => $donorId,
                'amount'                 => $amount,
                'status'                 => $status,
                'payment_destination_id' => $this->destId,
                'reviewed_by'            => $status === 'confirmed' ? $this->adminId : null,
                'reviewed_at'            => $status === 'confirmed' ? $at : null,
                'created_at'             => $at->copy()->subDay(),
                'updated_at'             => $at,
            ]);
            $this->donationCount++;
        } catch (\Throwable $e) {
            $this->donationFailed = true;
            $this->command?->warn('Donasi gagal dibuat, sisanya dilewati. Kirim pesan ini ke Claude: ' . $e->getMessage());
        }
    }

    private function insertRow(string $table, array $row): void
    {
        static $columns = [];
        $columns[$table] ??= Schema::getColumnListing($table);

        DB::table($table)->insert(array_intersect_key($row, array_flip($columns[$table])));
    }
}