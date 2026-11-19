<?php

namespace App\Console\Commands;

use App\Support\FirebaseRelay;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DeliverFirebaseMessages extends Command
{
    protected $signature = 'firebase:deliver {--limit=100}';
    protected $description = 'Kirim ulang pembaruan Firebase yang belum berhasil dikirim.';
    public function handle(FirebaseRelay $relay): int
    {
        $rows = DB::table('firebase_deliveries')->whereNull('delivered_at')
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('created_at')->limit(max(1, min(1000, (int) $this->option('limit'))))->pluck('id');
        foreach ($rows as $id) $relay->deliver($id);
        $this->info('Antrean pembaruan Firebase diperiksa.');
        return self::SUCCESS;
    }
}
