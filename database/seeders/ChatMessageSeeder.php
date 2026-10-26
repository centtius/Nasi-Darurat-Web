<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Percakapan untuk halaman Pesan, dibuat dari permintaan bantuan akun @penerima.test
 * (jalankan UserSeeder dulu). Aman dijalankan berulang.
 *
 * Jalankan: php artisan db:seed --class=ChatMessageSeeder
 */
class ChatMessageSeeder extends Seeder
{
    private const DOMAIN = 'penerima.test';

    /** r = penerima, a = petugas */
    private const THREADS = [
        [
            ['r', 'Selamat sore Admin, permintaan makanan untuk keluarga kami belum ada kabar. Apakah sudah diproses?'],
            ['a', 'Sore, Bu. Permintaan sudah kami terima dan sedang diverifikasi. Mohon tunggu kabar berikutnya.'],
            ['r', 'Baik, terima kasih. Kami masih di posko dan stok makanan sudah habis.'],
        ],
        [
            ['r', 'Lapor Admin, air di gang mulai naik. Posko darurat bagian bawah sudah tidak bisa dipakai.'],
            ['a', 'Terima kasih laporannya. Kami arahkan penyaluran ke titik evakuasi yang lebih tinggi.'],
            ['r', 'Siap, kami tunggu. Butuh sekitar 150 porsi untuk makan siang, ada balita juga.'],
            ['a', 'Dicatat. Dapur umum menyiapkan 150 porsi, rute prioritas ke lokasi Anda.'],
        ],
        [
            ['a', 'Paket Anda sudah dalam perjalanan. Mohon siapkan penerima di lokasi.'],
            ['r', 'Baik, kami tunggu di depan posko. Perkiraan tiba jam berapa?'],
            ['a', 'Perkiraan tiba sekitar 30 menit lagi.'],
            ['r', 'Paketnya sudah diterima, terima kasih banyak.'],
        ],
        [
            ['r', 'Alamat pengantaran kami sedikit berubah, sekarang di balai warga sebelah masjid.'],
            ['a', 'Baik, alamat sudah kami perbarui. Mohon kirim nomor yang bisa dihubungi kurir.'],
            ['r', 'Nomornya sama dengan yang terdaftar, ya.'],
        ],
        [
            ['r', 'Apakah masih bisa menambah porsi untuk lansia? Ada dua orang yang butuh makanan lunak.'],
            ['a', 'Bisa. Kami catat sebagai permintaan tambahan dan diteruskan ke dapur umum.'],
        ],
        [
            ['r', 'Selamat pagi, kami mengungsi di balai warga dan belum menerima jatah makan hari ini.'],
        ],
    ];

    public function run(): void
    {
        $this->cleanup();

        $adminId = DB::table('users')->where('staff_role', 'super_admin')->value('id')
            ?? DB::table('users')->whereNotNull('staff_role')->value('id');

        if (! $adminId) {
            $this->command?->warn('Tidak ada akun petugas (staff_role terisi). Buat satu akun admin dulu.');

            return;
        }

        $requests = DB::table('assistance_requests as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->where('u.email', 'like', '%@' . self::DOMAIN)
            ->orderBy('r.id')
            ->limit(count(self::THREADS) * 2)
            ->get(['r.id', 'r.user_id']);

        if ($requests->isEmpty()) {
            $this->command?->warn('Tidak ada permintaan bantuan milik @' . self::DOMAIN . '. Jalankan dulu: php artisan db:seed --class=UserSeeder');

            return;
        }

        $messages = 0;
        $threads = 0;

        foreach ($requests as $i => $req) {
            $script = self::THREADS[$i % count(self::THREADS)];
            // percakapan terbaru di atas; selang antar-pesan 6-25 menit
            $at = now()->subHours(1 + $i * 6)->subMinutes(count($script) * 15);

            foreach ($script as [$who, $text]) {
                $at = $at->copy()->addMinutes(rand(6, 25));
                if ($at->isFuture()) {
                    $at = now()->subMinutes(rand(1, 5));
                }

                try {
                    DB::table('chat_messages')->insert([
                        'request_id' => $req->id,
                        'sender_id'  => $who === 'r' ? $req->user_id : $adminId,
                        'body'       => $text,
                        'created_at' => $at,
                        'updated_at' => $at,
                    ]);
                    $messages++;
                } catch (\Throwable $e) {
                    $this->command?->warn('Pesan gagal dibuat. Kirim pesan ini ke Claude: ' . $e->getMessage());

                    return;
                }
            }
            $threads++;
        }

        $this->command?->info("Selesai: {$threads} percakapan, {$messages} pesan.");
    }

    private function cleanup(): void
    {
        $ids = DB::table('assistance_requests as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->where('u.email', 'like', '%@' . self::DOMAIN)
            ->pluck('r.id')
            ->all();

        if ($ids) {
            DB::table('chat_messages')->whereIn('request_id', $ids)->delete();
        }
    }
}