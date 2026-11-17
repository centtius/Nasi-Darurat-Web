<?php

namespace Database\Seeders;

use App\Support\OperationalAlerts as OA;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UserSeeder extends Seeder
{
    private const DOMAIN = 'penerima.test';
    private const PASSWORD = 'password';
    private const TZ = 'Asia/Jakarta';

    private const TYPES = ['F' => 'food', 'S' => 'staples', 'M' => 'money'];
    private const STATUSES = ['C' => 'completed', 'D' => 'dispatched', 'P' => 'processing', 'W' => 'pending', 'R' => 'rejected', 'X' => 'cancelled'];
    private const COUNTED = ['completed', 'dispatched', 'processing'];   // status yang menghitung jatah bulanan
    private const STARTED = ['completed', 'dispatched', 'processing'];   // status yang sudah mulai diproses

    /** Cadangan bila database tidak menyebutkan daftar nilai yang diizinkan. */
    private const FALLBACK_FULFILL = [
        'goods' => ['delivery', 'courier', 'biteship', 'shipping', 'kurir'],
        'money' => ['transfer', 'bank_transfer', 'xendit', 'midtrans', 'payment'],
    ];

    /** [nama, perempuan?, tanggal lahir, telepon, alamat, latitude, longitude, status akun, umur akun (hari)] */
    private const PEOPLE = [
        'siti'    => ['Siti Aminah',       true,  '1991-03-14', '+62 812-3456-7890', 'Jl. Tambaklorok Raya No. 12, RT 05/RW 03, Tanjung Mas, Semarang Utara',            -6.9530, 110.4370, 'active',  44],
        'ahmad'   => ['Ahmad Fauzi',       false, '1988-07-02', '+62 813-8901-2345', 'Jl. Kemijen Raya No. 8, RT 02/RW 01, Kemijen, Semarang Timur',                   -6.9745, 110.4410, 'active',  41],
        'ratna'   => ['Ratna Sari',        true,  '1985-11-21', '+62 856-7890-1234', 'Jl. Genuk Krajan Raya No. 21, RT 07/RW 04, Genuksari, Genuk',                    -6.9600, 110.4700, 'active',  39],
        'bambang' => ['Bambang Wijaya',    false, '1979-05-09', '+62 821-2233-4455', 'Jl. Kaligawe Gang Mawar No. 5, RT 04/RW 04, Kaligawe, Gayamsari',                -6.9790, 110.4560, 'blocked', 36],
        'dewi'    => ['Dewi Sartika',      true,  '1994-01-30', '+62 878-9900-1122', 'Jl. Tlogosari Raya No. 17, RT 03/RW 02, Tlogosari Kulon, Pedurungan',            -7.0000, 110.4650, 'active',  33],
        'hendra'  => ['Hendra Gunawan',    false, '1982-09-17', '+62 811-9876-5432', 'Jl. Bandarharjo Baru Gang Melati No. 3, RT 01/RW 05, Bandarharjo, Semarang Utara', -6.9630, 110.4250, 'active',  30],
        'lestari' => ['Lestari Handayani', true,  '1990-12-05', '+62 819-4455-6677', 'Jl. Pedurungan Tengah No. 9, RT 06/RW 02, Pedurungan Tengah, Pedurungan',          -7.0020, 110.4800, 'active',  27],
        'yusuf'   => ['Yusuf Maulana',     false, '1996-04-23', '+62 822-1100-3344', 'Jl. Ngesrep Timur V No. 14, RT 08/RW 03, Sumurboto, Banyumanik',                 -7.0600, 110.4350, 'active',  24],
        'nurul'   => ['Nurul Hidayati',    true,  '1987-08-11', '+62 857-6677-8899', 'Jl. Mrican Tengah No. 30, RT 07/RW 07, Mugassari, Semarang Selatan',             -6.9930, 110.4200, 'active',  21],
        'agus'    => ['Agus Prasetyo',     false, '1975-02-28', '+62 815-2200-9911', 'Jl. Pandean Lamper Gang Mawar No. 6, RT 09/RW 05, Pandean Lamper, Gayamsari',    -6.9900, 110.4500, 'active',  18],
        'fitri'   => ['Fitri Rahmawati',   true,  '1999-06-19', '+62 877-3344-5566', 'Jl. Sendangmulyo Raya No. 22, RT 02/RW 06, Sendangmulyo, Tembalang',             -7.0530, 110.4750, 'active',  15],
        'rizky'   => ['Rizky Ramadhan',    false, '2001-10-03', '+62 896-5544-3322', 'Jl. Sampangan Raya No. 11, RT 05/RW 02, Bendan Ngisor, Gajahmungkur',            -7.0100, 110.3980, 'active',  12],
        'marlina' => ['Marlina Siregar',   true,  '1983-03-27', '+62 838-7766-1100', 'Rusunawa Kudu Blok C Lt. 3 No. 305, Kudu, Genuk',                                -6.9620, 110.4600, 'active',  9],
        'joko'    => ['Joko Santoso',      false, '1970-12-12', '+62 852-4433-2211', 'Jl. Karangayu Raya No. 27, RT 03/RW 08, Karangayu, Semarang Barat',              -6.9780, 110.3900, 'blocked', 7],
    ];

    /** Rencana riwayat: [bulan lalu, bulan ini]. F makanan, S bahan pokok, M uang; C selesai, D dikirim, P diproses, W menunggu, R ditolak, X batal. */
    private const PLAN = [
        'siti'    => [['F:C', 'S:C', 'M:C'], ['F:C', 'M:W']],
        'ahmad'   => [['F:C', 'M:C'],        ['S:C', 'F:D']],
        'ratna'   => [['F:C', 'S:C'],        ['M:C', 'F:C', 'S:P', 'M:W', 'F:W']],   // melebihi batas 2 permintaan
        'bambang' => [['F:C', 'S:C'],        ['M:R']],
        'dewi'    => [['S:C'],               ['F:W']],
        'hendra'  => [['F:C', 'M:C', 'S:C'], ['F:C', 'M:C', 'S:P', 'F:W']],           // melebihi batas 1
        'lestari' => [['F:C'],               ['S:C', 'F:P']],
        'yusuf'   => [['F:C'],               ['F:C', 'M:X']],
        'nurul'   => [[],                    ['S:C', 'F:C', 'M:D', 'F:W']],           // melebihi batas 1
        'agus'    => [[],                    ['F:C', 'S:C', 'M:P', 'S:W']],           // melebihi batas 1
        'fitri'   => [[],                    ['F:C', 'S:C', 'M:P', 'M:W']],           // melebihi batas 1
        'rizky'   => [[],                    ['F:C', 'S:W']],
        'marlina' => [[],                    ['M:C', 'F:C', 'S:P']],                  // tepat di batas
        'joko'    => [[],                    ['F:C', 'F:R']],
    ];

    private const NEEDS = [
        'food'    => ['Paket makanan siap saji untuk 4 orang', 'Paket makanan siap saji untuk 6 orang', 'Makanan lunak untuk balita dan lansia'],
        'staples' => ['Sembako darurat untuk satu pekan', 'Beras, minyak, dan telur untuk keluarga 5 orang', 'Bahan pokok untuk kebutuhan dapur rumah tangga'],
        'money'   => ['Bantuan uang untuk kebutuhan mendesak', 'Uang tunai untuk membeli susu dan popok bayi', 'Bantuan uang untuk biaya pengobatan anggota keluarga'],
    ];

    private const REASONS = [
        'food'    => ['Dapur rumah terendam banjir sehingga keluarga tidak bisa memasak.', 'Mengungsi di posko dan belum menerima jatah makan.', 'Ada balita dan lansia yang butuh makanan lunak.'],
        'staples' => ['Pencari nafkah utama kehilangan pekerjaan dan stok pangan habis.', 'Stok beras dan minyak habis terbawa banjir.', 'Dapur umum tutup sementara sehingga warga memasak sendiri.'],
        'money'   => ['Perlu membeli kebutuhan mendesak yang tidak tersedia di posko.', 'Biaya pengobatan anak setelah terdampak banjir.', 'Perlu membayar angkutan untuk kembali ke rumah.'],
    ];

    private const EXTRA_REASONS = [
        'Banjir susulan merendam rumah lagi sehingga stok makanan kembali rusak.',
        'Ada balita dan lansia tambahan yang menumpang di rumah, kebutuhan melebihi jatah reguler.',
        'Pencari nafkah jatuh sakit, penghasilan keluarga terhenti bulan ini.',
    ];

    private const AMOUNTS = [200000, 250000, 300000];
    private const COURIERS = ['gojek', 'grab', 'jne', 'sicepat'];      // kode kurir Biteship
    private const BANKS = ['BCA', 'BNI', 'BRI', 'Mandiri'];
    private const WALLETS = ['GoPay', 'OVO', 'DANA'];

    private int $created = 0;
    private int $failed = 0;
    private ?string $firstError = null;
    private array $warned = [];
    private array $learned = [];     // 'goods' | 'money' => nilai fulfillment_method yang diterima database
    private ?array $info = null;

    public function run(): void
    {
        $this->preflight();
        $this->cleanup();

        $hash = Hash::make(self::PASSWORD);
        $serial = 1000;

        foreach (self::PEOPLE as $key => [$name, $female, $born, $phone, $addr, $lat, $lng, $status, $daysAgo]) {
            $nik = $this->nik($born, $female, ++$serial); // nomor urut unik, jadi NIK tidak pernah kembar
            [$id, $joined] = $this->createUser($hash, $key, $name, $phone, $nik, $status, $daysAgo);

            $user = (object) ['id' => $id, 'full_name' => $name, 'phone' => $phone];
            $place = ['address' => $addr, 'lat' => $lat, 'lng' => $lng];
            [$prev, $cur] = self::PLAN[$key];

            $monthStart = Carbon::now(self::TZ)->startOfMonth();
            $from = $joined->copy()->addHours(2);
            $seq = 0;

            $this->seedGroup($user, $place, $prev, max($monthStart->copy()->subMonthNoOverflow(), $from), $monthStart->copy()->subHours(2), $seq);
            $this->seedGroup($user, $place, $cur, max($monthStart, $from), now()->subMinutes(20), $seq);
        }

        $this->guarantee();

        $limit = OA::monthlyLimit();
        $queue = count(OA::quotaUsers());
        $this->command?->info(count(self::PEOPLE) . " penerima dan {$this->created} permintaan bantuan dibuat. Setiap penerima punya NIK, alamat, dan riwayat permintaan. {$queue} akun melebihi batas {$limit} permintaan bulan ini dan menunggu Super Admin. Kata sandi: " . self::PASSWORD);
    }

    // ---------------------------------------------------------------- akun

    private function createUser(string $hash, string $emailLocal, string $name, string $phone, string $nik, string $status, int $daysAgo): array
    {
        $at = now()->subDays($daysAgo)->subHours(rand(1, 10));

        $id = DB::table('users')->insertGetId([
            'email'             => $emailLocal . '@' . self::DOMAIN,
            'password'          => $hash,
            'staff_role'        => null,
            'account_status'    => $status,
            'email_verified_at' => $at,
            'created_at'        => $at,
            'updated_at'        => $at,
        ]);

        DB::table('profiles')->insert([
            'user_id' => $id, 'full_name' => $name, 'phone' => $phone,
            'created_at' => $at, 'updated_at' => $at,
        ]);

        DB::table('identity_documents')->insert([
            'user_id' => $id, 'nik' => $nik,
            'ktp_path' => "ktp/seed/{$id}.jpg", // berkas tidak ada; hanya penanda
            'uploaded_at' => $at, 'created_at' => $at, 'updated_at' => $at,
        ]);

        return [(int) $id, $at];
    }

    /** NIK fiktif 16 digit: wilayah 999901 (tidak ada) + tanggal lahir (perempuan: hari + 40) + nomor urut. */
    private function nik(string $born, bool $female, int $serial): string
    {
        $d = new \DateTimeImmutable($born);
        $day = (int) $d->format('d') + ($female ? 40 : 0);

        return '999901' . sprintf('%02d', $day) . $d->format('m') . $d->format('y') . sprintf('%04d', $serial);
    }

    // ---------------------------------------------------------------- permintaan bantuan

    private function seedGroup(object $u, array $place, array $items, Carbon $from, Carbon $to, int &$seq): void
    {
        $n = count($items);
        if ($n === 0) {
            return;
        }

        if ($to->lte($from)) {
            if ($to->lt(Carbon::now(self::TZ)->startOfMonth())) {
                return; // akun terlalu baru untuk punya riwayat bulan lalu
            }
            $from = $to->copy()->subMinutes($n * 10);
        }

        $a = $from->getTimestamp();
        $b = $to->getTimestamp();

        foreach ($items as $i => $code) {
            [$t, $s] = explode(':', $code);
            $type = self::TYPES[$t];
            $status = self::STATUSES[$s];
            $money = $type === 'money';
            $kind = $money ? 'money' : 'goods';
            $k = $seq++;

            $at = now()->setTimestamp((int) round($a + ($b - $a) * ($i + 1) / ($n + 1)));
            $extra = $status === 'pending' && $i >= 3;      // permintaan tambahan di atas batas
            $reasons = $extra ? self::EXTRA_REASONS : self::REASONS[$type];
            $needs = self::NEEDS[$type];

            $row = [
                'user_id'            => $u->id,
                'assistance_type'    => $type,
                'need_description'   => $needs[$k % count($needs)],
                'reason'             => $reasons[$k % count($reasons)],
                'recipient_name'     => $u->full_name,
                'contact_phone'      => $u->phone,
                'fulfillment_method' => $this->learned[$kind] ?? ($money
                    ? $this->pick('fulfillment_method', '/transfer|xendit|midtrans|bank|payment|disburse/i', 'transfer')
                    : $this->pick('fulfillment_method', '/biteship|courier|kurir|delivery|antar|ship/i', 'delivery')),
                'delivery_address'   => $place['address'],
                'latitude'           => round($place['lat'] + ($k % 3) * 0.0004, 6),   // titik tujuan Biteship
                'longitude'          => round($place['lng'] + ($k % 3) * 0.0004, 6),
                'requested_amount'   => $money ? self::AMOUNTS[$k % count(self::AMOUNTS)] : null,
                'requested_provider' => $money ? null : self::COURIERS[$k % count(self::COURIERS)],
                'status'             => $status,
                'quota_month'        => in_array($status, self::COUNTED, true)
                    ? $at->copy()->timezone(self::TZ)->startOfMonth()->toDateString() : null,
                'processing_started_at'      => in_array($status, self::STARTED, true) ? min(now(), $at->copy()->addHour()) : null,
                'cancelled_at'               => $status === 'cancelled' ? $at->copy()->addHours(3) : null,
                'cancellation_reason'        => $status === 'cancelled' ? 'Dibatalkan oleh penerima.' : null,
                'status_before_cancellation' => $status === 'cancelled' ? 'pending' : null,
                'created_at'         => $at,
                'updated_at'         => $status === 'pending' ? $at : min(now(), $at->copy()->addDays(1 + $k % 3)),
            ];

            if ($money) {
                $row += $this->paymentFields($u, $k);
            }

            $this->insertRequest($row, $kind);
        }
    }

    /** Rekening tujuan transfer (nomor sandbox untuk uji Xendit / Midtrans). */
    private function paymentFields(object $u, int $k): array
    {
        $wallet = $k % 2 === 1;
        $channel = $wallet
            ? $this->pick('recipient_payment_channel', '/wallet|e-?money|ovo|gopay|dana/i', 'ewallet')
            : $this->pick('recipient_payment_channel', '/bank|transfer|virtual|va/i', 'bank_transfer');

        return [
            'recipient_payment_channel'  => $channel,
            'recipient_payment_provider' => $wallet ? self::WALLETS[$k % count(self::WALLETS)] : self::BANKS[$k % count(self::BANKS)],
            'recipient_account_number'   => $wallet ? preg_replace('/\D/', '', (string) $u->phone) : '8' . str_pad((string) $u->id, 9, '0', STR_PAD_LEFT),
            'recipient_account_name'     => $u->full_name,
        ];
    }

    private function insertRequest(array $row, string $kind): void
    {
        $row = array_intersect_key($row, $this->info()['columns']);

        $error = $this->tryInsert($row);
        if ($error === null) {
            return;
        }

        // Nilai fulfillment_method ditolak: coba nilai cadangan, ingat yang berhasil untuk baris berikutnya.
        if (isset($row['fulfillment_method']) && $this->looksLikeValueError($error)) {
            foreach (self::FALLBACK_FULFILL[$kind] as $candidate) {
                if ($candidate === $row['fulfillment_method']) {
                    continue;
                }
                if ($this->tryInsert(['fulfillment_method' => $candidate] + $row) === null) {
                    $this->learned[$kind] = $candidate;
                    $this->warnOnce("learn:{$kind}", "fulfillment_method '{$row['fulfillment_method']}' ditolak; dipakai '{$candidate}' untuk " . ($kind === 'money' ? 'bantuan uang' : 'makanan/bahan pokok') . '.');

                    return;
                }
            }
        }

        $this->failed++;
        $this->firstError ??= $error->getMessage();
    }

    private function tryInsert(array $row): ?\Throwable
    {
        try {
            DB::table('assistance_requests')->insert($row);
            $this->created++;

            return null;
        } catch (\Throwable $e) {
            return $e;
        }
    }

    private function looksLikeValueError(\Throwable $e): bool
    {
        $m = strtolower($e->getMessage());

        return str_contains($m, 'fulfillment_method') || str_contains($m, 'check constraint') || str_contains($m, 'invalid input value for enum');
    }

    private function guarantee(): void
    {
        $bad = DB::table('users as u')
            ->leftJoin('assistance_requests as r', function ($j) {
                $j->on('r.user_id', '=', 'u.id')->whereNull('r.deleted_at');
            })
            ->where('u.email', 'like', '%@' . self::DOMAIN)
            ->groupBy('u.id', 'u.email')
            ->havingRaw('COUNT(r.delivery_address) = 0')
            ->pluck('u.email')
            ->all();

        if (! $bad) {
            return;
        }

        $msg = count($bad) . ' penerima belum punya riwayat permintaan / alamat: ' . implode(', ', $bad) . '.';
        if ($this->firstError) {
            $msg .= "\nGalat database pertama: " . $this->firstError;
        }
        $msg .= "\n" . $this->rulesSummary();

        throw new \RuntimeException($msg);
    }

    private function rulesSummary(): string
    {
        $lines = ['--- Aturan tabel assistance_requests (kirim ke Claude bila masih gagal) ---'];
        foreach ($this->constraints() as $def) {
            $lines[] = $def;
        }
        $lines[] = 'Kolom wajib tanpa nilai bawaan: ' . implode(', ', $this->info()['required']);

        return implode("\n", $lines);
    }

    // ---------------------------------------------------------------- membaca aturan database

    /** @return array{columns: array<string,true>, required: string[], enums: array<string,string>} */
    private function info(): array
    {
        if ($this->info !== null) {
            return $this->info;
        }

        $columns = [];
        $required = [];
        $enums = [];

        foreach (DB::select(
            "SELECT column_name, is_nullable, column_default, is_identity, udt_name
             FROM information_schema.columns
             WHERE table_schema = current_schema() AND table_name = 'assistance_requests'"
        ) as $c) {
            $columns[$c->column_name] = true;
            $enums[$c->column_name] = $c->udt_name;
            if ($c->is_nullable === 'NO' && $c->column_default === null && $c->is_identity !== 'YES') {
                $required[] = $c->column_name;
            }
        }

        return $this->info = ['columns' => $columns, 'required' => $required, 'enums' => $enums];
    }

    /** Nilai yang diizinkan database untuk satu kolom (enum atau CHECK sederhana). Kosong = tidak terbatas / tidak diketahui. */
    private function allowed(string $column): array
    {
        static $cache = [];
        if (isset($cache[$column])) {
            return $cache[$column];
        }

        $vals = [];

        try {
            foreach (DB::select(
                'SELECT e.enumlabel AS v FROM pg_enum e JOIN pg_type t ON t.oid = e.enumtypid WHERE t.typname = ? ORDER BY e.enumsortorder',
                [$this->info()['enums'][$column] ?? '']
            ) as $e) {
                $vals[] = $e->v;
            }

            if (! $vals) {
                $names = array_keys($this->info()['columns']);
                foreach ($this->constraints() as $def) {
                    if (! preg_match('/\b' . preg_quote($column, '/') . '\b/', $def)) {
                        continue;
                    }
                    // lewati aturan silang yang menyebut kolom lain
                    $others = array_filter($names, fn ($n) => $n !== $column && preg_match('/\b' . preg_quote($n, '/') . '\b/', $def));
                    if ($others) {
                        continue;
                    }
                    if (preg_match_all("/'([^']+)'/", $def, $m)) {
                        $vals = array_merge($vals, $m[1]);
                    }
                }
            }
        } catch (\Throwable) {
            // tidak bisa membaca aturan: pakai nilai bawaan
        }

        return $cache[$column] = array_values(array_unique($vals));
    }

    private function constraints(): array
    {
        try {
            return array_map(
                fn ($r) => $r->d,
                DB::select("SELECT pg_get_constraintdef(oid) AS d FROM pg_constraint WHERE conrelid = 'assistance_requests'::regclass AND contype = 'c'")
            );
        } catch (\Throwable) {
            return [];
        }
    }

    private function pick(string $column, string $regex, string $fallback): string
    {
        $allowed = $this->allowed($column);
        if (! $allowed) {
            return $fallback;
        }

        foreach ($allowed as $v) {
            if (preg_match($regex, $v)) {
                return $v;
            }
        }

        $this->warnOnce("pick:{$column}:{$fallback}", "Nilai {$column} yang diizinkan database: " . implode(', ', $allowed) . ". Tidak ada yang cocok dengan '{$fallback}', jadi dipakai '{$allowed[0]}'.");

        return in_array($fallback, $allowed, true) ? $fallback : $allowed[0];
    }

    private function preflight(): void
    {
        foreach (['status' => array_values(self::STATUSES), 'assistance_type' => array_values(self::TYPES)] as $col => $ours) {
            $allowed = $this->allowed($col);
            $bad = $allowed ? array_diff($ours, $allowed) : [];
            if ($bad) {
                $this->warnOnce("pre:{$col}", "Kolom {$col} tidak menerima: " . implode(', ', $bad) . '. Diizinkan: ' . implode(', ', $allowed) . '.');
            }
        }

        $filled = ['user_id', 'assistance_type', 'need_description', 'reason', 'recipient_name', 'contact_phone', 'fulfillment_method',
            'delivery_address', 'latitude', 'longitude', 'requested_amount', 'requested_provider', 'status', 'quota_month',
            'processing_started_at', 'cancelled_at', 'cancellation_reason', 'status_before_cancellation', 'created_at', 'updated_at',
            'recipient_payment_channel', 'recipient_payment_provider', 'recipient_account_number', 'recipient_account_name'];
        $missing = array_diff($this->info()['required'], $filled);
        if ($missing) {
            $this->warnOnce('pre:required', 'Kolom wajib yang belum diisi seeder: ' . implode(', ', $missing));
        }

        $limit = OA::monthlyLimit();
        if ($limit !== 3) {
            $this->warnOnce('limit', "Batas bulanan di database = {$limit}, bukan 3. Rencana PLAN dirancang untuk batas 3.");
        }
    }

    private function warnOnce(string $key, string $msg): void
    {
        if (! isset($this->warned[$key])) {
            $this->warned[$key] = true;
            $this->command?->warn($msg);
        }
    }

    // ---------------------------------------------------------------- pembersihan

    private function cleanup(): void
    {
        $ids = DB::table('users')->where('email', 'like', '%@' . self::DOMAIN)->pluck('id')->all();
        if (! $ids) {
            return;
        }

        // Satu transaksi: kalau ada FK yang masih menahan, tidak ada data yang terhapus setengah jalan.
        DB::transaction(function () use ($ids) {
            $requestIds = DB::table('assistance_requests')->whereIn('user_id', $ids)->pluck('id')->all();
            if ($requestIds) {
                foreach (['chat_messages', 'abuse_reports', 'distributions', 'assistance_reviews'] as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'request_id')) {
                        DB::table($table)->whereIn('request_id', $requestIds)->delete();
                    }
                }
                DB::table('assistance_requests')->whereIn('id', $requestIds)->delete();
            }

            foreach (['notifications', 'admin_case_actions', 'donor_applications', 'identity_documents', 'profiles'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'user_id')) {
                    DB::table($table)->whereIn('user_id', $ids)->delete();
                }
            }
            DB::table('users')->whereIn('id', $ids)->delete();
        });
    }
}