<?php

namespace App\Console\Commands;

use App\Support\DemoDataCleanup;
use Illuminate\Console\Command;

class CleanDemoData extends Command
{
    protected $signature = 'app:clean-demo-data {--apply : Hapus data contoh yang teridentifikasi} {--manifest= : Simpan rincian hasil ke berkas privat}';
    protected $description = 'Periksa atau bersihkan data seeder tanpa menghapus staf, akun nyata, atau konfigurasi.';

    public function handle(DemoDataCleanup $cleanup): int
    {
        $result = $cleanup->execute((bool) $this->option('apply'));
        if ($path = $this->option('manifest')) file_put_contents($path, json_encode($result, JSON_PRETTY_PRINT));
        unset($result['ids']);
        $this->line(json_encode($result, JSON_PRETTY_PRINT));
        return self::SUCCESS;
    }
}
