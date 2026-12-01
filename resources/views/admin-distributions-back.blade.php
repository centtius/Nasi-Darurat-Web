<style>
    /* Lebar & padding halaman: sama dengan halaman Manajemen Penyaluran / Pengguna */
    .fi-main:has(.ds-back-wrap), .fi-page:has(.ds-back-wrap) {
        max-width: none !important; width: 100% !important; margin-inline: 0 !important;
    }
    .fi-main:has(.ds-back-wrap) { padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; }
    .fi-main:has(.ds-back-wrap) .fi-header-heading {
        font-family: 'Inter', sans-serif; font-size: 1.75rem; font-weight: 700;
        letter-spacing: -.01em; line-height: 1.3;
    }

    .ds-back-wrap { margin-bottom: .75rem; }
    .ds-back {
        display: inline-flex; align-items: center; gap: .4rem;
        background: #fff; border: 1px solid rgba(0,0,0,.07); border-radius: 999px;
        padding: .55rem 1.1rem; font-family: 'Inter', system-ui, sans-serif;
        font-size: .9rem; font-weight: 600; color: #00668f; text-decoration: none;
        box-shadow: 0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10);
        transition: background .15s ease;
    }
    .ds-back:hover { background: #f4f1e8; }
</style>

<div class="ds-back-wrap">
    <a class="ds-back" href="{{ \App\Filament\Pages\ManageDistributions::getUrl() }}">
        ← Kembali ke Penyaluran
    </a>
</div>