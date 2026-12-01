<?php

namespace App\Support;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageDistributions;
use Filament\Notifications\Notification;

/** Pembantu bersama untuk tiga halaman tinjauan. */
trait ReviewPageHelpers
{
    /** Semua keputusan hanya boleh dibuat Super Admin yang aktif. */
    protected function guard(): void
    {
        $u = auth()->user();
        abort_unless($u && $u->staff_role === 'super_admin' && $u->account_status === 'active', 403);
    }

    public function dashboardUrl(): string
    {
        return Dashboard::getUrl();
    }

    /** Tujuan tombol "Kembali ke Manajemen Penyaluran". */
    public function distributionsUrl(): string
    {
        return ManageDistributions::getUrl();
    }

    protected function notify(string $title, string $type = 'success', ?string $body = null): void
    {
        $n = Notification::make()->title($title);
        if ($body) {
            $n->body($body);
        }
        match ($type) {
            'success' => $n->success(),
            'warning' => $n->warning(),
            default   => $n->danger(),
        };
        $n->send();
    }

    protected function personName(?int $id): string
    {
        if (! $id) {
            return '—';
        }

        return \Illuminate\Support\Facades\DB::selectOne('SELECT full_name FROM profiles WHERE user_id = ?', [$id])->full_name ?? '—';
    }
}