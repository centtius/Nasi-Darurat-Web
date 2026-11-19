<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Removes only accounts carrying BOTH the known seeder domain and KTP marker. */
class DemoDataCleanup
{
    public function execute(bool $apply = false): array
    {
        return DB::transaction(function () use ($apply): array {
            $users = DB::table('users as u')->join('identity_documents as i', 'i.user_id', '=', 'u.id')
                ->whereNull('u.staff_role')->where(function ($q): void {
                    $q->where(function ($q): void {
                        $q->whereRaw("split_part(lower(u.email), '@', 2) = 'penerima.test'")
                            ->whereRaw("i.ktp_path = 'ktp/seed/' || u.id::text || '.jpg'");
                    })->orWhere(function ($q): void {
                        $q->whereRaw("split_part(lower(u.email), '@', 2) = 'donatur.test'")
                            ->whereRaw("i.ktp_path = 'seed/ktp-' || u.id::text || '.jpg'");
                    });
                })->pluck('u.id')->all();
            $keys = collect(DB::select("SELECT tc.table_name, kcu.column_name FROM information_schema.table_constraints tc JOIN information_schema.key_column_usage kcu ON tc.constraint_name=kcu.constraint_name AND tc.constraint_schema=kcu.constraint_schema WHERE tc.constraint_type='PRIMARY KEY' AND tc.constraint_schema='public'"))->pluck('column_name', 'table_name')->all();
            $relations = DB::select("SELECT tc.table_name AS child,kcu.column_name AS col,ccu.table_name AS parent,ccu.column_name AS parent_col FROM information_schema.table_constraints tc JOIN information_schema.key_column_usage kcu ON tc.constraint_name=kcu.constraint_name AND tc.constraint_schema=kcu.constraint_schema JOIN information_schema.constraint_column_usage ccu ON ccu.constraint_name=tc.constraint_name AND ccu.constraint_schema=tc.constraint_schema WHERE tc.constraint_type='FOREIGN KEY' AND tc.constraint_schema='public'");
            $sets = ['users' => $users];
            do {
                $changed = false;
                foreach ($relations as $fk) {
                    if (empty($sets[$fk->parent])) continue;
                    if (! isset($keys[$fk->child], $keys[$fk->parent])) throw new RuntimeException('Relasi tanpa primary key tunggal tidak dapat dibersihkan otomatis.');
                    $ids = DB::table($fk->child)->whereIn($fk->col,
                        DB::table($fk->parent)->select($fk->parent_col)->whereIn($keys[$fk->parent], $sets[$fk->parent]))
                        ->pluck($keys[$fk->child])->all();
                    $old = $sets[$fk->child] ?? [];
                    $sets[$fk->child] = array_values(array_unique(array_merge($old, $ids)));
                    $changed = $changed || count($old) !== count($sets[$fk->child]);
                }
            } while ($changed);
            $sets['personal_access_tokens'] = DB::table('personal_access_tokens')
                ->where('tokenable_type', (new User)->getMorphClass())->whereIn('tokenable_id', $users)->pluck('id')->all();
            $sets = array_filter($sets, fn ($ids) => count($ids) > 0);
            foreach (['assistance_policy', 'payment_destinations', 'migrations'] as $protected) {
                if (! empty($sets[$protected])) throw new RuntimeException('Data contoh merujuk konfigurasi bersama; pembersihan dihentikan: '.$protected);
            }
            if (DB::table('users')->whereIn('id', $sets['users'] ?? [])->whereNotNull('staff_role')->exists()) throw new RuntimeException('Akun staf tidak boleh dihapus.');
            $remaining = array_keys($sets); $order = [];
            while ($remaining !== []) {
                $leaves = array_filter($remaining, function ($table) use ($relations, $remaining): bool {
                    foreach ($relations as $fk) {
                        if ($fk->parent === $table && $fk->child !== $table && in_array($fk->child, $remaining, true)) return false;
                    }
                    return true;
                });
                if ($leaves === []) throw new RuntimeException('Siklus foreign key ditemukan; tidak ada data yang dihapus.');
                array_push($order, ...array_values($leaves));
                $remaining = array_values(array_diff($remaining, $leaves));
            }
            $counts = array_map('count', $sets);
            if ($apply) {
                foreach ($order as $table) DB::table($table)->whereIn($keys[$table], $sets[$table])->delete();
            }
            return ['applied' => $apply, 'database' => DB::connection()->getDatabaseName(), 'counts' => $counts, 'ids' => $sets];
        });
    }
}
