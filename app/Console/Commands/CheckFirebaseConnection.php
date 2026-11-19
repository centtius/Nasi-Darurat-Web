<?php

namespace App\Console\Commands;

use App\Services\FirebaseGateway;
use Illuminate\Console\Command;

class CheckFirebaseConnection extends Command
{
    protected $signature = 'firebase:check';
    protected $description = 'Periksa koneksi server ke Firebase tanpa menampilkan kunci atau token.';
    public function handle(FirebaseGateway $firebase): int
    {
        if (! $firebase->ready()) { $this->error('Firebase belum dikonfigurasi di server.'); return self::FAILURE; }
        try {
            $result = $firebase->checkConnection();
            $this->line(json_encode($result));
            return $result['authorized'] ? self::SUCCESS : self::FAILURE;
        } catch (\Throwable $e) {
            $this->error('Koneksi Firebase belum berhasil. Periksa project, kunci privat, dan koneksi HTTPS server.');
            return self::FAILURE;
        }
    }
}
