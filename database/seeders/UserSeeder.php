<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UserSeeder extends Seeder
{
    private const DOMAIN = 'penerima.test';
    private const PASSWORD = 'password';

    // Tiga nilai ini cocok dengan OperationalAlerts::typeLabel() dan ::status().
    private const TYPE = 'food';                 // assistance_requests.assistance_type
    private const ST_NEW = 'pending';
    private const ST_PROCESS = 'processing';
    private const ST_DONE = 'completed';
    // TEBAKAN: satu-satunya nilai yang belum bisa saya pastikan. Ubah bila ditolak database.
    private const FULFILL = 'delivery';          // assistance_requests.fulfillment_method

    public function run(): void
    {
        $this->cleanup();

        $hash = Hash::make(self::PASSWORD);
        $ids = [];

        // ---------- Akun utama (data unik) ----------
        $people = [
            'siti'    => ['Siti Aminah',        true,  '1991-03-14', '+62 812-3456-7890', 'Posko Utama Cipinang Melayu, Makasar, Jakarta Timur',            'active',  44],
            'ahmad'   => ['Ahmad Fauzi',        false, '1988-07-02', '+62 813-8901-2345', 'Pos Lapangan Kampung Melayu, Jatinegara, Jakarta Timur',        'active',  41],
            'ratna'   => ['Ratna Sari',         true,  '1985-11-21', '+62 856-7890-1234', 'Shelter Evakuasi Gelanggang Remaja, Bidara Cina, Jakarta Timur', 'active',  39],
            'bambang' => ['Bambang Wijaya',     false, '1979-05-09', '+62 821-2233-4455', 'Pos RW 04 Kebon Baru, Tebet, Jakarta Selatan',                   'blocked', 36],
            'dewi'    => ['Dewi Sartika',       true,  '1994-01-30', '+62 878-9900-1122', 'Dapur Umum Pengadegan, Pancoran, Jakarta Selatan',               'active',  33],
            'hendra'  => ['Hendra Gunawan',     false, '1982-09-17', '+62 811-9876-5432', 'Pos Siaga Banjir Bidara Cina, Jatinegara, Jakarta Timur',        'active',  30],
            'lestari' => ['Lestari Handayani',  true,  '1990-12-05', '+62 819-4455-6677', 'Posko Kelurahan Rawajati, Pancoran, Jakarta Selatan',            'active',  27],
            'yusuf'   => ['Yusuf Maulana',      false, '1996-04-23', '+62 822-1100-3344', 'Masjid Al-Ikhlas Kalibata, Pancoran, Jakarta Selatan',           'active',  24],
            'nurul'   => ['Nurul Hidayati',     true,  '1987-08-11', '+62 857-6677-8899', 'Posko Warga RW 07 Cawang, Kramat Jati, Jakarta Timur',           'active',  21],
            'agus'    => ['Agus Prasetyo',      false, '1975-02-28', '+62 815-2200-9911', 'Pos Ronda Gang Mawar Manggarai, Tebet, Jakarta Selatan',         'active',  18],
            'fitri'   => ['Fitri Rahmawati',    true,  '1999-06-19', '+62 877-3344-5566', 'Balai Warga Pejaten Timur, Pasar Minggu, Jakarta Selatan',       'active',  15],
            'rizky'   => ['Rizky Ramadhan',     false, '2001-10-03', '+62 896-5544-3322', 'Posko Mahasiswa Kuningan, Setiabudi, Jakarta Selatan',           'active',  12],
            'marlina' => ['Marlina Siregar',    true,  '1983-03-27', '+62 838-7766-1100', 'Rusun Pulogadung Blok C, Pulogadung, Jakarta Timur',             'active',  9],
            'joko'    => ['Joko Santoso',       false, '1970-12-12', '+62 852-4433-2211', 'Pos Kesehatan Cililitan, Kramat Jati, Jakarta Timur',            'blocked', 7],
        ];

        $serial = 1000;
        $niks = [];
        foreach ($people as $key => [$name, $female, $born, $phone, $addr, $status, $daysAgo]) {
            $niks[$key] = $this->nik($born, $female, ++$serial);
            $ids[$key] = $this->createUser($hash, $key, $name, $phone, $niks[$key], $status, $daysAgo);
            $this->createRequests($ids[$key], $name, $phone, $addr, $daysAgo);
        }

        // ---------- Akun duplikat (dibuat belakangan, jadi "akun baru") ----------
        // 1) Telepon + alamat + NIK sama dengan Ahmad Fauzi (kecocokan terkuat)
        $d1 = $this->createUser($hash, 'ahmad.fauzy', 'Ahmad Fauzy', $people['ahmad'][3], $niks['ahmad'], 'active', 2);
        $this->createRequests($d1, 'Ahmad Fauzy', $people['ahmad'][3], $people['ahmad'][4], 2, 1);

        // 2) Telepon + alamat sama dengan Ratna Sari, NIK berbeda
        $d2 = $this->createUser($hash, 'ratna.s', 'Ratna S.', $people['ratna'][3], $this->nik('1986-01-08', true, ++$serial), 'active', 2);
        $this->createRequests($d2, 'Ratna S.', $people['ratna'][3], $people['ratna'][4], 2, 1);

        // 3) Hanya NIK sama dengan Dewi Sartika
        $d3 = $this->createUser($hash, 'dewi.sartika.p', 'Dewi Sartika Putri', '+62 859-1200-7788', $niks['dewi'], 'active', 1);
        $this->createRequests($d3, 'Dewi Sartika Putri', '+62 859-1200-7788', 'Posko Gotong Royong Duren Tiga, Pancoran, Jakarta Selatan', 1, 1);

        // 4) Hanya telepon sama dengan Hendra Gunawan
        $d4 = $this->createUser($hash, 'hendra.g', 'Hendra G.', $people['hendra'][3], $this->nik('1983-02-10', false, ++$serial), 'active', 1);
        $this->createRequests($d4, 'Hendra G.', $people['hendra'][3], 'Pos Logistik Kebon Pala, Makasar, Jakarta Timur', 1, 1);

        $total = count($people) + 4;
        $this->command?->info("Selesai: {$total} akun penerima dibuat (4 di antaranya duplikat). Kata sandi semua akun: " . self::PASSWORD);
    }

    // ---------------------------------------------------------------- helper

    private function cleanup(): void
    {
        $ids = DB::table('users')->where('email', 'like', '%@' . self::DOMAIN)->pluck('id')->all();
        if (! $ids) {
            return;
        }

        foreach (['admin_case_actions', 'assistance_requests', 'identity_documents', 'profiles'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn('user_id', $ids)->delete();
            }
        }
        DB::table('users')->whereIn('id', $ids)->delete();
    }

    /** NIK fiktif: wilayah 999901 (tidak ada) + tanggal lahir (perempuan: hari + 40) + nomor urut. */
    private function nik(string $born, bool $female, int $serial): string
    {
        $d = new \DateTimeImmutable($born);
        $day = (int) $d->format('d') + ($female ? 40 : 0);

        return '999901' . sprintf('%02d', $day) . $d->format('m') . $d->format('y') . sprintf('%04d', $serial);
    }

    private function createUser(string $hash, string $emailLocal, string $name, string $phone, string $nik, string $status, int $daysAgo): int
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
            'user_id'    => $id,
            'full_name'  => $name,
            'phone'      => $phone,
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        DB::table('identity_documents')->insert([
            'user_id'     => $id,
            'nik'         => $nik,
            'ktp_path'    => "ktp/seed/{$id}.jpg", // berkas tidak ada; hanya penanda
            'uploaded_at' => $at,
            'created_at'  => $at,
            'updated_at'  => $at,
        ]);

        return $id;
    }

    /** Beberapa permintaan bantuan; alamat terbaru dipakai halaman sebagai "Wilayah / Posko". */
    private function createRequests(int $userId, string $name, string $phone, string $address, int $accountAgeDays, int $count = 0): void
    {
        $samples = [
            ['Paket makanan siap saji untuk 4 orang', 'Dapur rumah terendam banjir sehingga keluarga tidak bisa memasak.', self::ST_DONE],
            ['Sembako darurat untuk satu pekan',      'Pencari nafkah utama kehilangan pekerjaan dan stok pangan habis.',   self::ST_DONE],
            ['Makanan balita dan lansia',             'Ada balita dan orang tua lansia yang membutuhkan makanan lunak.',    self::ST_PROCESS],
            ['Paket makanan siap saji untuk 6 orang', 'Mengungsi di posko dan belum menerima jatah makan.',                 self::ST_NEW],
        ];

        $count = $count ?: min(count($samples), 1 + ($userId % 4));

        for ($i = 0; $i < $count; $i++) {
            [$need, $reason, $status] = $samples[$i % count($samples)];
            // permintaan terbaru paling akhir, tidak lebih tua dari umur akunnya
            $ago = max(0, $accountAgeDays - 1 - ($count - 1 - $i) * 3);
            $at = now()->subDays($ago);
            $final = $count === 1 ? self::ST_NEW : $status;

            try {
                DB::table('assistance_requests')->insert([
                    'user_id'            => $userId,
                    'assistance_type'    => self::TYPE,
                    'need_description'   => $need,
                    'reason'             => $reason,
                    'recipient_name'     => $name,
                    'contact_phone'      => $phone,
                    'fulfillment_method' => self::FULFILL,
                    'delivery_address'   => $address,
                    'status'             => $final,
                    // permintaan yang masih menunggu belum menghitung kuota (quota_month kosong)
                    'quota_month'        => $final === self::ST_NEW ? null : $at->copy()->startOfMonth()->toDateString(),
                    'created_at'         => $at,
                    'updated_at'         => $at,
                ]);
            } catch (\Throwable $e) {
                $this->command?->warn('Permintaan bantuan gagal dibuat (cek nilai FULFILL di atas): ' . $e->getMessage());

                return;
            }
        }
    }
}