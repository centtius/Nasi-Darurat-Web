<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DistributionSeeder extends Seeder
{
    private const DOMAIN = 'penerima.test';

    /** state => nilai kolom status yang dicoba berurutan */
    private const STATUS = [
        'siap'    => ['preparing'],
        'jalan'   => ['shipping', 'in_delivery', 'delivering', 'disbursed', 'processing', 'preparing'],
        'selesai' => ['completed', 'delivered', 'done', 'received'],
        'gagal'   => ['stopped', 'failed', 'cancelled', 'canceled'],
    ];

    private ?int $adminId = null;
    private ?string $reviewTable = null;
    private bool $failed = false;
    private int $count = 0;
    private array $info = [];
    private array $allowedCache = [];

    public function run(): void
    {
        $this->cleanup();

        $this->adminId = DB::table('users')->where('staff_role', 'super_admin')->value('id')
            ?? DB::table('users')->whereNotNull('staff_role')->value('id')
            ?? DB::table('users')->value('id');
        $this->reviewTable = $this->findReviewTable();

        $requests = DB::table('assistance_requests as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->where('u.email', 'like', '%@' . self::DOMAIN)
            ->where('r.status', '!=', 'pending')
            ->orderBy('r.id')
            ->limit(30)
            ->get(['r.id', 'r.created_at']);

        if ($requests->isEmpty()) {
            $this->command?->warn('Tidak ada permintaan bantuan milik @' . self::DOMAIN . '. Jalankan dulu: php artisan db:seed --class=UserSeeder');

            return;
        }

        // pola status supaya semua jenis muncul
        $pattern = ['selesai', 'jalan', 'selesai', 'siap', 'selesai', 'gagal', 'jalan', 'selesai', 'selesai', 'siap'];
        // assistance_amount wajib > 0 (distributions_costs_check)
        $amounts = [75000, 100000, 150000, 250000, 350000, 500000];
        $ships = [0, 12000, 18000, 25000];
        $trans = [0, 0, 2500, 6500];

        foreach ($requests as $i => $req) {
            if ($this->failed) {
                break;
            }

            $state = $pattern[$i % count($pattern)];
            $t = $this->times($state);

            $amount = $amounts[$i % count($amounts)];
            $reviewId = $this->reviewFor((int) $req->id, $amount);
            if ($reviewId === null && $this->failed) {
                break;
            }

            $this->insertDistribution($state, [
                'request_id'          => $req->id,
                'review_id'           => $reviewId ?? 1,
                'operator_id'         => $this->adminId,
                'assistance_amount'   => $amount,
                'shipping_fee'        => $ships[$i % count($ships)],
                'transfer_fee'        => $trans[$i % count($trans)],
                // bukti wajib ada begitu dana dicairkan (distributions_disbursement_proof_check)
                'operator_proof_path' => $t['disbursed'] ? 'bukti/seed/' . ($i + 1) . '.jpg' : null,
                'disbursed_at'        => $t['disbursed'],
                'completed_at'        => $t['completed'],
                'stopped_at'          => $t['stopped'],
                'created_at'          => $t['created'],
                'updated_at'          => $t['completed'] ?? $t['stopped'] ?? $t['disbursed'] ?? $t['created'],
            ]);
        }

        if (! $this->failed) {
            $this->command?->info("Selesai: {$this->count} penyaluran dibuat.");
        }
    }

    // ---------------------------------------------------------------- waktu

    private function times(string $state): array
    {
        $created = now()->subDays(rand(1, 3))->subHours(rand(1, 6));
        $out = ['created' => $created, 'disbursed' => null, 'completed' => null, 'stopped' => null];

        if ($state === 'jalan') {
            $out['created'] = now()->subHours(rand(4, 9));
            $out['disbursed'] = now()->subMinutes(rand(30, 180));
        } elseif ($state === 'selesai') {
            $out['created'] = now()->subDays(rand(4, 22));
            $out['disbursed'] = $out['created']->copy()->addHours(rand(2, 8));
            $out['completed'] = $out['disbursed']->copy()->addHours(rand(1, 6));
        } elseif ($state === 'gagal') {
            $out['created'] = now()->subDays(rand(2, 6));
            $out['disbursed'] = $out['created']->copy()->addHours(rand(2, 6));
            $out['stopped'] = $out['disbursed']->copy()->addHours(rand(2, 5));
        }

        return $out;
    }

    // ---------------------------------------------------------------- penyaluran

    private function insertDistribution(string $state, array $row): void
    {
        $last = null;

        foreach (self::STATUS[$state] as $status) {
            try {
                $this->insertRow('distributions', $row + ['status' => $status]);
                $this->count++;

                return;
            } catch (\Throwable $e) {
                $last = $e;
            }
        }

        $this->failed = true;
        $this->command?->warn('Penyaluran gagal dibuat. Kirim pesan ini ke Claude: ' . $last?->getMessage());
    }

    // ---------------------------------------------------------------- review

    /** Tabel yang dirujuk distributions.review_id (lewat foreign key, atau tebakan nama). */
    private function findReviewTable(): ?string
    {
        try {
            $fk = DB::selectOne(
                "SELECT ccu.table_name AS t
                 FROM information_schema.table_constraints tc
                 JOIN information_schema.key_column_usage kcu
                   ON tc.constraint_name = kcu.constraint_name AND tc.table_schema = kcu.table_schema
                 JOIN information_schema.constraint_column_usage ccu
                   ON ccu.constraint_name = tc.constraint_name AND ccu.table_schema = tc.table_schema
                 WHERE tc.constraint_type = 'FOREIGN KEY' AND tc.table_name = 'distributions' AND kcu.column_name = 'review_id'
                 LIMIT 1"
            );
            if ($fk?->t) {
                return $fk->t;
            }
        } catch (\Throwable) {
            // lanjut ke tebakan
        }

        foreach (['assistance_request_reviews', 'request_reviews', 'assistance_reviews', 'reviews'] as $t) {
            if (Schema::hasTable($t)) {
                return $t;
            }
        }

        return null;
    }

    /** Ambil review yang sudah ada untuk permintaan ini, atau buat baru. */
    private function reviewFor(int $requestId, int $budget): ?int
    {
        $t = $this->reviewTable;
        if (! $t) {
            return null;
        }

        $cols = Schema::getColumnListing($t);

        if (in_array('request_id', $cols, true)) {
            $id = DB::table($t)->where('request_id', $requestId)->value('id');
            if ($id) {
                return (int) $id;
            }
        }

        try {
            $at = now()->subDays(rand(1, 20));
            $ok = '/approv|accept|setuju|valid|verif|layak/i';

            return $this->insertRow($t, [
                'request_id'  => $requestId,
                'reviewer_id' => $this->adminId,
                'reviewed_by' => $this->adminId,
                'admin_id'    => $this->adminId,
                'operator_id' => $this->adminId,
                'review_type' => $this->fit($t, 'review_type', 'request', '/request|initial|approval|verif|eligib|permintaan/i'),
                'status'      => $this->fit($t, 'status', 'approved', $ok),
                'decision'    => $this->fit($t, 'decision', 'approved', $ok),
                // review approved wajib punya anggaran > 0 (assistance_reviews_budget_decision_check)
                'approved_budget' => $budget,
                'note'        => 'Data diverifikasi dan layak disalurkan.',
                'review_note' => 'Data diverifikasi dan layak disalurkan.',
                'reviewed_at' => $at,
                'created_at'  => $at,
                'updated_at'  => $at,
            ]);
        } catch (\Throwable $e) {
            $this->failed = true;
            $this->command?->warn("Review di tabel {$t} gagal dibuat. Kirim pesan ini ke Claude: " . $e->getMessage());

            return null;
        }
    }

    // ---------------------------------------------------------------- pembersihan

    private function cleanup(): void
    {
        $reqIds = DB::table('assistance_requests as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->where('u.email', 'like', '%@' . self::DOMAIN)
            ->pluck('r.id')
            ->all();

        if (! $reqIds) {
            return;
        }

        $table = $this->findReviewTable();

        DB::table('distributions')->whereIn('request_id', $reqIds)->delete();

        if ($table && Schema::hasColumn($table, 'request_id')) {
            try {
                DB::table($table)->whereIn('request_id', $reqIds)->delete();
            } catch (\Throwable) {
                // dibiarkan bila masih dirujuk tabel lain
            }
        }
    }

    // ---------------------------------------------------------------- penyisipan sadar-skema

    /**
     * Hanya mengisi kolom yang ada di tabel. Kolom wajib (NOT NULL tanpa nilai bawaan)
     * yang belum terisi dilengkapi otomatis dari aturan database. Mengembalikan id baris baru.
     */
    private function insertRow(string $table, array $row): int
    {
        $info = $this->columnInfo($table);
        $row = array_intersect_key($row, $info);

        foreach ($info as $col => $meta) {
            if (! $meta['required'] || ($row[$col] ?? null) !== null) {
                continue;
            }

            $guess = $this->guessValue($table, $col, $meta['type']);
            if ($guess !== null) {
                $row[$col] = $guess;
            }
        }

        return (int) DB::table($table)->insertGetId($row);
    }

    /** @return array<string, array{type:string, udt:string, required:bool}> */
    private function columnInfo(string $table): array
    {
        if (isset($this->info[$table])) {
            return $this->info[$table];
        }

        $out = [];
        foreach (DB::select(
            'SELECT column_name, data_type, udt_name, is_nullable, column_default, is_identity
             FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ?',
            [$table]
        ) as $c) {
            $out[$c->column_name] = [
                'type'     => (string) $c->data_type,
                'udt'      => (string) $c->udt_name,
                'required' => $c->is_nullable === 'NO' && $c->column_default === null && $c->is_identity !== 'YES',
            ];
        }

        return $this->info[$table] = $out;
    }

    /** Nilai yang diizinkan untuk satu kolom (enum atau CHECK sederhana). Kosong = bebas / tidak terbaca. */
    private function allowed(string $table, string $column): array
    {
        $key = "{$table}.{$column}";
        if (isset($this->allowedCache[$key])) {
            return $this->allowedCache[$key];
        }

        $vals = [];

        try {
            $udt = $this->columnInfo($table)[$column]['udt'] ?? '';
            foreach (DB::select(
                'SELECT e.enumlabel AS v FROM pg_enum e JOIN pg_type t ON t.oid = e.enumtypid WHERE t.typname = ? ORDER BY e.enumsortorder',
                [$udt]
            ) as $e) {
                $vals[] = $e->v;
            }

            if (! $vals) {
                $names = array_keys($this->columnInfo($table));
                foreach (DB::select(
                    "SELECT pg_get_constraintdef(oid) AS d FROM pg_constraint WHERE conrelid = CAST(? AS regclass) AND contype = 'c'",
                    [$table]
                ) as $c) {
                    if (! preg_match('/\b' . preg_quote($column, '/') . '\b/', $c->d)) {
                        continue;
                    }
                    // lewati aturan silang yang menyebut kolom lain
                    $others = array_filter($names, fn ($n) => $n !== $column && preg_match('/\b' . preg_quote($n, '/') . '\b/', $c->d));
                    if ($others) {
                        continue;
                    }
                    if (preg_match_all("/'([^']+)'/", $c->d, $m)) {
                        $vals = array_merge($vals, $m[1]);
                    }
                }
            }
        } catch (\Throwable) {
            // tidak bisa membaca aturan: dianggap bebas
        }

        return $this->allowedCache[$key] = array_values(array_unique($vals));
    }

    /** Pakai $value bila diizinkan; kalau tidak, pilih nilai diizinkan yang cocok dengan $regex, lalu yang pertama. */
    private function fit(string $table, string $column, string $value, string $regex): ?string
    {
        if (! isset($this->columnInfo($table)[$column])) {
            return $value;
        }

        $allowed = $this->allowed($table, $column);
        if (! $allowed || in_array($value, $allowed, true)) {
            return $value;
        }

        foreach ($allowed as $v) {
            if (preg_match($regex, $v)) {
                return $v;
            }
        }

        return $allowed[0];
    }

    /** Tebakan untuk kolom wajib yang belum terisi. Kunci asing tidak bisa ditebak. */
    private function guessValue(string $table, string $col, string $type): mixed
    {
        $allowed = $this->allowed($table, $col);
        if ($allowed) {
            return $allowed[0];
        }

        $c = strtolower($col);
        if (str_ends_with($c, '_id')) {
            return null;
        }

        return match (true) {
            str_contains($type, 'timestamp')                                                                 => now(),
            $type === 'date'                                                                                 => now()->toDateString(),
            $type === 'boolean'                                                                              => false,
            in_array($type, ['integer', 'bigint', 'smallint', 'numeric', 'double precision', 'real'], true) => 0,
            in_array($type, ['json', 'jsonb'], true)                                                         => '{}',
            default                                                                                          => str_contains($c, 'note') ? 'Data contoh.' : '',
        };
    }
}