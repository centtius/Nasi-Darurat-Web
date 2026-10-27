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
    private const GATEWAY = 'Midtrans';   // atau 'Xendit'

    private ?int $adminId = null;
    private array $dests = [];          // [['id' =>, 'channel' =>, 'provider' =>], ...]
    private int $donationCount = 0;
    private int $failed = 0;
    private ?string $firstError = null;
    private array $warned = [];
    private array $filled = [];
    private array $info = [];

    public function run(): void
    {
        $this->cleanup();

        $hash = Hash::make(self::PASSWORD);
        $this->adminId = DB::table('users')->where('staff_role', 'super_admin')->value('id')
            ?? DB::table('users')->whereNotNull('staff_role')->value('id');
        $this->dests = $this->loadDestinations();

        // [nama, email, telepon, status akun, hari sejak disetujui, donasi: [kapan, nominal, status?]]
        $donors = [
            ['Hendra Wijaya',                   'hendra.wijaya',   '+62 812-9876-5432', 'active',  200, [[150, 2500000], [120, 3000000], [95, 3500000], [35, 3500000]]],
            ['Dr. Ratna Kusuma',                'ratna.kusuma',    '+62 811-2345-6789', 'active',  260, [[210, 1000000], [150, 1500000], ['m2', 2000000], ['m1', 2000000], ['m0', 2500000]]],
            ['PT Berkah Pangan Nusantara',      'berkah.pangan',   '+62 21-5544-3322',  'active',  300, [['m2', 2500000], ['m1', 2500000], ['m0', 3000000]]],
            ['Maya Indah',                      'maya.indah',      '+62 856-1122-3344', 'active',  12,  [[9, 100000], [3, 250000], [1, 150000, 'awaiting_payment']]],
            ['Kevin Pratama',                   'kevin.pratama',   '+62 813-7788-9900', 'active',  180, [[100, 2000000], [45, 2500000], [1, 750000, 'pending_review']]],
            ['Yayasan Peduli Sesama',           'peduli.sesama',   '+62 22-7201-9988',  'active',  320, [[220, 1500000], [190, 1500000], [160, 2000000], ['m2', 2500000], ['m1', 2500000], ['m0', 3000000]]],
            ['Anita Wulandari',                 'anita.wulandari', '+62 818-3300-4411', 'active',  95,  [[20, 500000], [2, 500000, 'pending_review']]],
            ['Budi Hartono',                    'budi.hartono',    '+62 821-7700-5522', 'active',  400, [[220, 1000000], [190, 1000000], [10, 1000000, 'rejected']]],
            ['Clara Tan',                       'clara.tan',       '+62 877-5566-1133', 'active',  240, [['m2', 750000], ['m1', 750000], ['m0', 1000000], [1, 300000, 'pending_review']]],
            ['Fajar Nugroho',                   'fajar.nugroho',   '+62 852-6677-2200', 'active',  5,   [[3, 200000]]],
            ['Sri Wahyuni',                     'sri.wahyuni',     '+62 819-2200-7733', 'active',  210, []],
            ['Komunitas Berbagi Kebon Jeruk',   'berbagi.kj',      '+62 21-8890-1122',  'active',  150, [[110, 1000000], [60, 1500000]]],
            ['Indra Kurniawan',                 'indra.kurniawan', '+62 838-9900-1144', 'blocked', 170, [[160, 1500000], [70, 1500000]]],
            ['UD Sembako Barokah',              'sembako.barokah', '+62 815-4433-6677', 'active',  280, [[200, 1000000], ['m2', 1500000], ['m1', 1500000], ['m0', 1500000]]],
        ];

        $expected = 0;
        foreach ($donors as $i => [$name, $local, $phone, $status, $approvedAgo, $donations]) {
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

            foreach ($donations as $k => $row) {
                $expected++;
                $this->createDonation($uid, $name, $row[0], $row[1], $row[2] ?? 'confirmed', $this->destinationFor($i, $k, $name));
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

        foreach ($this->filled as $table => $cols) {
            $this->command?->warn("Kolom wajib di {$table} diisi otomatis dengan nilai contoh: " . implode(', ', array_keys($cols)));
        }

        if ($expected > 0 && $this->donationCount === 0) {
            throw new \RuntimeException(
                "Tidak satu pun donasi berhasil dibuat.\nGalat database pertama: " . ($this->firstError ?? '-') . "\n" . $this->rulesSummary('donations')
            );
        }

        $this->command?->info(
            'Selesai: ' . count($donors) . ' donatur disetujui, 2 pendaftar menunggu, ' . $this->donationCount . ' donasi dibuat'
            . ($this->failed ? " ({$this->failed} gagal)" : '') . '. Bentuk donasi: ' . $this->destinationSummary() . '. Kata sandi: ' . self::PASSWORD
        );
    }

    // ---------------------------------------------------------------- bentuk donasi (payment_destinations)

    private function loadDestinations(): array
    {
        if (! Schema::hasTable('payment_destinations')) {
            $this->command?->warn('Tabel payment_destinations tidak ada, donasi dibuat tanpa bentuk pembayaran.');

            return [];
        }

        $this->ensureSandboxDestinations();

        $all = array_map(
            fn ($r) => ['id' => (int) $r->id, 'channel' => (string) $r->channel, 'provider' => (string) $r->provider_name],
            DB::table('payment_destinations')->orderBy('id')->get(['id', 'channel', 'provider_name'])->all()
        );

        // Donasi seed hanya memakai tujuan sandbox; bila gagal dibuat, pakai tujuan apa pun yang ada.
        $sandbox = array_values(array_filter($all, fn ($d) => stripos($d['provider'], 'sandbox') !== false));

        return $sandbox ?: $all;
    }

    /** Pastikan ada tujuan pembayaran sandbox untuk tiap saluran (tidak menggandakan yang sudah ada). */
    private function ensureSandboxDestinations(): void
    {
        $g = self::GATEWAY;
        $have = array_map(
            fn ($r) => (string) $r->channel,
            DB::table('payment_destinations')->where('provider_name', 'ilike', '%sandbox%')->get(['channel'])->all()
        );
        $now = now();

        foreach ([
            ['bank_transfer', "{$g} Sandbox (Virtual Account BCA)", '8077000000000001'],
            ['qris',          "{$g} Sandbox (QRIS)",                null],
            ['e_wallet',      "{$g} Sandbox (GoPay)",               '081234567890'],
        ] as [$channel, $provider, $accNo]) {
            if (in_array($channel, $have, true)) {
                continue;
            }

            try {
                $this->insertRow('payment_destinations', [
                    'channel' => $channel, 'provider_name' => $provider, 'account_name' => 'Dapur Darurat Nusantara',
                    'account_number' => $accNo, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            } catch (\Throwable $e) {
                $this->command?->warn('Tujuan pembayaran sandbox gagal dibuat: ' . $e->getMessage());

                return;
            }
        }
    }

    /** Lembaga condong transfer bank; perorangan bergantian antar semua saluran yang ada. */
    private function destinationFor(int $donorIndex, int $k, string $name): ?array
    {
        if (! $this->dests) {
            return null;
        }

        if (preg_match('/^(PT|UD|Yayasan|Komunitas)\b/u', $name)) {
            $bank = array_values(array_filter($this->dests, fn ($d) => $d['channel'] === 'bank_transfer'));
            if ($bank) {
                return $bank[$k % count($bank)];
            }
        }

        return $this->dests[($donorIndex + $k) % count($this->dests)];
    }

    private function destinationSummary(): string
    {
        if (! $this->dests) {
            return 'tidak ada';
        }

        $labels = ['bank_transfer' => 'Transfer Bank', 'qris' => 'QRIS', 'e_wallet' => 'E-Wallet'];

        return self::GATEWAY . ' Sandbox: ' . implode(', ', array_unique(array_map(fn ($d) => $labels[$d['channel']] ?? $d['channel'], $this->dests)));
    }

    // ---------------------------------------------------------------- akun dan donasi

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

    private function createDonation(int $donorId, string $donorName, int|string $when, int $amount, string $status, ?array $dest): void
    {
        $at = $this->when($when);
        $reviewed = in_array($status, ['confirmed', 'rejected'], true);
        $seq = $this->donationCount + $this->failed + 1;

        $row = [
            'donor_id'               => $donorId,
            'amount'                 => $amount,
            'status'                 => $status,
            'payment_destination_id' => $dest['id'] ?? null,
            'reviewed_by'            => $reviewed ? $this->adminId : null,
            'reviewed_at'            => $reviewed ? $at : null,
            // dibayar lewat gateway sandbox: bukti manual hanya ada pada donasi yang masih/pernah diperiksa admin
            'paid_at'                => $status === 'awaiting_payment' ? null : $at->copy()->subHours(20),
            'proof_path'             => in_array($status, ['pending_review', 'rejected'], true) ? "bukti/seed/donasi-{$seq}.jpg" : null,
            'rejection_reason'       => $status === 'rejected' ? 'Bukti pembayaran tidak sesuai nominal.' : null,
            'created_at'             => $at->copy()->subDay(),
            'updated_at'             => $at,
        ];

        try {
            $this->insertRow('donations', $row, [
                'at' => $at, 'amount' => $amount, 'name' => $donorName, 'channel' => $dest['channel'] ?? null, 'seq' => $seq,
            ]);
            $this->donationCount++;
        } catch (\Throwable $e) {
            $this->failed++;
            if ($this->firstError === null) {
                $this->firstError = $e->getMessage();
                $this->command?->warn('Donasi gagal dibuat: ' . $e->getMessage());
            }
        }
    }

    // ---------------------------------------------------------------- penyisipan sadar-skema

    /** Hanya mengisi kolom yang ada di tabel; kolom wajib yang belum diisi dilengkapi nilai contoh. */
    private function insertRow(string $table, array $row, array $ctx = []): void
    {
        $info = $this->info($table);
        $row = array_intersect_key($row, $info);

        foreach ($info as $col => $meta) {
            if (! $meta['required'] || ($row[$col] ?? null) !== null) {
                continue;
            }
            $guess = $this->guessValue($col, $meta['type'], $ctx);
            if ($guess !== null) {
                $row[$col] = $guess;
                $this->filled[$table][$col] = true;
            }
        }

        DB::table($table)->insert($row);
    }

    /** @return array<string, array{type:string, required:bool}> */
    private function info(string $table): array
    {
        if (isset($this->info[$table])) {
            return $this->info[$table];
        }

        $out = [];
        foreach (DB::select(
            'SELECT column_name, data_type, is_nullable, column_default, is_identity
             FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ?',
            [$table]
        ) as $c) {
            $out[$c->column_name] = [
                'type'     => (string) $c->data_type,
                'required' => $c->is_nullable === 'NO' && $c->column_default === null && $c->is_identity !== 'YES',
            ];
        }

        return $this->info[$table] = $out;
    }

    private function guessValue(string $col, string $type, array $ctx): mixed
    {
        $c = strtolower($col);

        if (str_ends_with($c, '_id')) {
            return null;                                   // kunci asing tidak bisa ditebak
        }
        if (preg_match('/proof|path|file|receipt|photo|image|url/', $c)) {
            return 'bukti/seed/donasi-' . ($ctx['seq'] ?? 0) . '.jpg';
        }
        if (str_contains($c, 'amount') || str_contains($c, 'total')) {
            return $ctx['amount'] ?? 0;
        }
        if (str_contains($c, 'name')) {
            return $ctx['name'] ?? 'Contoh';
        }
        if (str_contains($c, 'account')) {
            return '1234567890';
        }
        if (str_contains($c, 'bank') || str_contains($c, 'provider')) {
            return 'BCA';
        }
        if (str_contains($c, 'method') || str_contains($c, 'channel')) {
            return $ctx['channel'] ?? 'bank_transfer';
        }
        if (str_contains($c, 'note') || str_contains($c, 'reason')) {
            return 'Data contoh.';
        }

        return match (true) {
            str_contains($type, 'timestamp')                                                   => $ctx['at'] ?? now(),
            $type === 'date'                                                                   => ($ctx['at'] ?? now())->toDateString(),
            $type === 'boolean'                                                                => false,
            in_array($type, ['integer', 'bigint', 'smallint', 'numeric', 'double precision', 'real'], true) => 0,
            in_array($type, ['json', 'jsonb'], true)                                           => '{}',
            default                                                                            => '',
        };
    }

    private function rulesSummary(string $table): string
    {
        $lines = ["--- Aturan tabel {$table} (kirim ke Claude bila masih gagal) ---"];

        try {
            foreach (DB::select("SELECT pg_get_constraintdef(oid) AS d FROM pg_constraint WHERE conrelid = CAST(? AS regclass) AND contype IN ('c', 'f')", [$table]) as $r) {
                $lines[] = $r->d;
            }
        } catch (\Throwable) {
            // abaikan
        }

        $required = array_keys(array_filter($this->info($table), fn ($m) => $m['required']));
        $lines[] = 'Kolom wajib tanpa nilai bawaan: ' . implode(', ', $required);

        return implode("\n", $lines);
    }
}