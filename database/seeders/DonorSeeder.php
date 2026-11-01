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

    private int $adminId = 0;
    private int $seq = 0;
    private int $nikSeq = 0;

    /** Donasi uang (lewat Xendit sandbox). */
    private static function m(int|string $when, int $amount, string $method, string $status = 'confirmed'): array
    {
        return ['money', $when, $amount, $method, $status];
    }

    /** Donasi bahan pangan: $items = [[item, jumlah, satuan], ...]. */
    private static function g(int|string $when, array $items, string $status = 'confirmed'): array
    {
        return ['goods', $when, $items, $status];
    }

    public function run(): void
    {
        $this->adminId = (int) (DB::table('users')->where('staff_role', 'super_admin')->value('id')
            ?? DB::table('users')->whereNotNull('staff_role')->value('id')
            ?? 0);

        if (! $this->adminId) {
            throw new \RuntimeException('Belum ada akun staf/admin. Buat akun admin dulu sebelum menjalankan DonorSeeder.');
        }

        $this->cleanup();
        $hash = Hash::make(self::PASSWORD);

        $beras = fn (float $q) => ['beras', $q, 'kg'];
        $telur = fn (float $q) => ['telur', $q, 'butir'];
        $minyak = fn (float $q) => ['minyak', $q, 'liter'];

        // [nama, email, telepon, status akun, hari sejak disetujui, donasi[]]
        $donors = [
            ['Hendra Wijaya',                 'hendra.wijaya',   '+62 812-9876-5432', 'active',  200, [self::m(150, 2500000, 'BCA'), self::m(120, 3000000, 'BCA'), self::m(95, 3500000, 'QRIS'), self::m(35, 3500000, 'BCA')]],
            ['Dr. Ratna Kusuma',              'ratna.kusuma',    '+62 811-2345-6789', 'active',  260, [self::m(210, 1000000, 'OVO'), self::g(150, [$beras(25), $minyak(10)]), self::m('m2', 2000000, 'OVO'), self::m('m1', 2000000, 'GOPAY'), self::m('m0', 2500000, 'GOPAY')]],
            ['PT Berkah Pangan Nusantara',    'berkah.pangan',   '+62 21-5544-3322',  'active',  300, [self::g('m2', [$beras(200), $minyak(60), $telur(600)]), self::g('m1', [$beras(200), $telur(600)]), self::m('m0', 3000000, 'MANDIRI')]],
            ['Maya Indah',                    'maya.indah',      '+62 856-1122-3344', 'active',  12,  [self::m(9, 100000, 'GOPAY'), self::m(3, 250000, 'QRIS'), self::m(1, 150000, 'DANA', 'awaiting_payment')]],
            ['Kevin Pratama',                 'kevin.pratama',   '+62 813-7788-9900', 'active',  180, [self::m(100, 2000000, 'BNI'), self::m(45, 2500000, 'BNI'), self::g(1, [$telur(120)], 'pending_review')]],
            ['Yayasan Peduli Sesama',         'peduli.sesama',   '+62 22-7201-9988',  'active',  320, [self::m(220, 1500000, 'BCA'), self::m(190, 1500000, 'BCA'), self::g(160, [$beras(100), $minyak(24)]), self::m('m2', 2500000, 'BCA'), self::m('m1', 2500000, 'BCA'), self::g('m0', [$telur(300), $beras(80)])]],
            ['Anita Wulandari',               'anita.wulandari', '+62 818-3300-4411', 'active',  95,  [self::g(20, [$beras(10), $telur(30)]), self::g(2, [$minyak(4)], 'pending_review')]],
            ['Budi Hartono',                  'budi.hartono',    '+62 821-7700-5522', 'active',  400, [self::m(220, 1000000, 'MANDIRI'), self::m(190, 1000000, 'MANDIRI'), self::m(10, 1000000, 'QRIS', 'expired'), self::g(14, [$beras(5)], 'rejected')]],
            ['Clara Tan',                     'clara.tan',       '+62 877-5566-1133', 'active',  240, [self::m('m2', 750000, 'DANA'), self::m('m1', 750000, 'DANA'), self::m('m0', 1000000, 'DANA'), self::g(1, [$telur(60)], 'pending_review')]],
            ['Fajar Nugroho',                 'fajar.nugroho',   '+62 852-6677-2200', 'active',  5,   [self::m(3, 200000, 'QRIS')]],
            ['Sri Wahyuni',                   'sri.wahyuni',     '+62 819-2200-7733', 'active',  210, []],
            ['Komunitas Berbagi Kebon Jeruk', 'berbagi.kj',      '+62 21-8890-1122',  'active',  150, [self::g(110, [$beras(50), $minyak(12), $telur(180)]), self::m(60, 1500000, 'BCA')]],
            ['Indra Kurniawan',               'indra.kurniawan', '+62 838-9900-1144', 'blocked', 170, [self::m(160, 1500000, 'BNI'), self::m(70, 1500000, 'BNI')]],
            ['UD Sembako Barokah',            'sembako.barokah', '+62 815-4433-6677', 'active',  280, [self::g(200, [$beras(150), $minyak(40)]), self::g('m2', [$telur(360)]), self::m('m1', 1500000, 'MANDIRI'), self::g('m0', [$beras(100), $minyak(30)])]],
        ];

        foreach ($donors as [$name, $local, $phone, $status, $approvedAgo, $donations]) {
            $approvedAt = now()->subDays($approvedAgo)->setTime(10, 0);
            $uid = $this->createUser($hash, $local, $name, $phone, $status, $approvedAt->copy()->subDays(2));

            DB::table('donor_applications')->insert([
                'user_id'      => $uid,
                'status'       => 'approved',
                'submitted_at' => $approvedAt->copy()->subDay(),
                'reviewed_by'  => $this->adminId,
                'reviewed_at'  => $approvedAt,
                'created_at'   => $approvedAt->copy()->subDay(),
                'updated_at'   => $approvedAt,
            ]);

            foreach ($donations as $d) {
                $this->createDonation($uid, $d);
            }
        }

        // Pendaftar yang masih menunggu persetujuan
        foreach ([['Wahyu Setiawan', 'wahyu.setiawan', '+62 819-8800-6611'], ['Lia Permatasari', 'lia.permatasari', '+62 838-4411-9955']] as [$name, $local, $phone]) {
            $at = now()->subDays(2)->setTime(9, 0);
            $uid = $this->createUser($hash, $local, $name, $phone, 'active', $at->copy()->subDay());
            DB::table('donor_applications')->insert([
                'user_id' => $uid, 'status' => 'pending', 'submitted_at' => $at, 'created_at' => $at, 'updated_at' => $at,
            ]);
        }

        $this->command?->info(count($donors) . ' donatur, 2 pendaftar, ' . $this->seq . ' donasi dibuat. Kata sandi: ' . self::PASSWORD);
    }

    private function cleanup(): void
    {
        $ids = DB::table('users')->where('email', 'like', '%@' . self::DOMAIN)->pluck('id')->all();
        if (! $ids) {
            return;
        }

        // donation_items ikut terhapus (cascade).
        // identity_documents wajib dihapus sebelum users (foreign key restrictOnDelete).
        foreach ([
            ['donations', 'donor_id'],
            ['donor_applications', 'user_id'],
            ['admin_case_actions', 'user_id'],
            ['identity_documents', 'user_id'],
            ['profiles', 'user_id'],
        ] as [$table, $col]) {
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
            'user_id' => $id, 'full_name' => $name, 'phone' => $phone, 'created_at' => $at, 'updated_at' => $at,
        ]);

        // NIK palsu (16 digit, hanya untuk uji coba) + path KTP palsu
        if (Schema::hasTable('identity_documents')) {
            DB::table('identity_documents')->insert([
                'user_id'     => $id,
                'nik'         => '3374' . str_pad((string) (++$this->nikSeq), 12, '0', STR_PAD_LEFT),
                'ktp_path'    => 'seed/ktp-' . $id . '.jpg',
                'uploaded_at' => $at,
                'created_at'  => $at,
                'updated_at'  => $at,
            ]);
        }

        return $id;
    }

    /** Angka = hari lalu; 'm0'/'m1'/'m2' = bulan ini / 1 / 2 bulan lalu (untuk status "Rutin"). */
    private function when(int|string $w): Carbon
    {
        if (is_int($w)) {
            return now()->subDays($w)->setTime(rand(8, 17), rand(0, 59));
        }

        $k = (int) substr($w, 1);
        $d = now()->startOfMonth()->subMonthsNoOverflow($k)->addDays(8 + $k * 2)->setTime(10, 0);

        return $d->isFuture() ? now()->subHours(3 + $k) : $d;
    }

    private function createDonation(int $donorId, array $d): void
    {
        $at = $this->when($d[1]);
        $this->seq++;
        $orderId = 'SEED-' . str_pad((string) $this->seq, 5, '0', STR_PAD_LEFT);

        if ($d[0] === 'money') {
            [, , $amount, $method, $status] = $d;

            DB::table('donations')->insert([
                'donor_id'               => $donorId,
                'type'                   => 'money',
                'amount'                 => $amount,
                'status'                 => $status,
                'order_id'               => $orderId,
                'gateway'                => 'xendit',
                'gateway_transaction_id' => 'seed-inv-' . $this->seq,
                'payment_method'         => $status === 'confirmed' ? $method : null,
                'invoice_url'            => 'https://checkout-staging.xendit.co/web/seed-' . $this->seq,
                'expires_at'             => match ($status) {
                    'expired'          => $at,
                    'awaiting_payment' => now()->addHours(12),
                    default            => $at->copy()->addDay(),
                },
                'paid_at'                => $status === 'confirmed' ? $at : null,
                'gateway_payload'        => $status === 'confirmed'
                    ? json_encode(['seed' => true, 'status' => 'PAID', 'payment_channel' => $method])
                    : null,
                'created_at'             => $at->copy()->subHour(),
                'updated_at'             => $at,
            ]);

            return;
        }

        [, , $items, $status] = $d;
        $reviewed = in_array($status, ['confirmed', 'rejected'], true);

        $id = DB::table('donations')->insertGetId([
            'donor_id'    => $donorId,
            'type'        => 'goods',
            'amount'      => null,
            'status'      => $status,
            'order_id'    => $orderId,
            'reviewed_by' => $reviewed ? $this->adminId : null,
            'reviewed_at' => $reviewed ? $at : null,
            'review_note' => $status === 'rejected' ? 'Barang tidak sesuai dengan yang didaftarkan.' : null,
            'created_at'  => $at->copy()->subDay(),
            'updated_at'  => $at,
        ]);

        foreach ($items as [$item, $qty, $unit]) {
            DB::table('donation_items')->insert([
                'donation_id' => $id, 'item' => $item, 'quantity' => $qty, 'unit' => $unit,
                'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }
}