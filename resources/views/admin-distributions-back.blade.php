<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

    /* Lebar & padding halaman: sama persis dengan halaman Manajemen Penyaluran */
    .fi-main:has(.ds-page-marker), .fi-page:has(.ds-page-marker) {
        max-width: none !important; width: 100% !important; margin-inline: 0 !important;
    }
    .fi-main:has(.ds-page-marker) { padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; }
    .fi-main:has(.ds-page-marker) .fi-header-heading {
        font-family: 'Inter', sans-serif; font-size: 1.75rem; font-weight: 700;
        letter-spacing: -.01em; line-height: 1.3; overflow-wrap: anywhere; margin: 0;
    }

    /* Judul dan tombol kembali sejajar secara vertikal */
    @media (min-width: 640px) {
        .fi-main:has(.ds-page-marker) .fi-header { align-items: center !important; }
    }

    /* Tombol kembali (header action, warna gray) berbentuk pil */
    .fi-main:has(.ds-page-marker) .fi-header .fi-btn.fi-color-gray {
        display: inline-flex; align-items: center; gap: .4rem;
        background: #fff;
        border: 1px solid rgba(0,0,0,.07);
        border-radius: 999px;
        padding: .55rem 1.1rem;
        font-family: 'Inter', system-ui, sans-serif;
        font-size: .9rem; font-weight: 600;
        color: #00668f;
        box-shadow: 0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10);
        transition: background .15s ease;
    }
    .fi-main:has(.ds-page-marker) .fi-header .fi-btn.fi-color-gray:hover { background: #f4f1e8; }
    .fi-main:has(.ds-page-marker) .fi-header .fi-btn.fi-color-gray svg { color: #00668f; }

    /* ------------------------------------------------------------------
       Halaman create: selebar halaman, gaya kartu sama dengan Manajemen Penyaluran
       ------------------------------------------------------------------ */
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page {
        font-family: 'Inter', system-ui, sans-serif;
        row-gap: 1.5rem !important;
    }

    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-form {
        max-width: none;
        width: 100%;
        margin-inline: 0;
        row-gap: 1.5rem !important;
    }

    /* Kartu */
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-section {
        background: #fff;
        border: 1px solid rgba(0,0,0,.07);
        border-radius: 18px;
        box-shadow: 0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10);
    }
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-section-content {
        padding: 1.25rem 1.25rem !important;
    }
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-fo-component-ctn {
        gap: 1.15rem !important;
    }

    /* Input bergaya pil, seragam dengan kolom cari di Manajemen Penyaluran */
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-input-wrp {
        border-radius: 999px;
        background: #faf8f1;
        box-shadow: 0 0 0 1px #e3dfd4;
    }
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-input-wrp:focus-within {
        background: #fff;
        box-shadow: 0 0 0 2px #00668f;
    }
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-input,
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-select-input {
        font-size: .95rem;
    }

    /* Tombol "Cek ongkir": rata kiri, warna biru seragam dengan tombol lain */
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-form-actions {
        margin: 0 !important;
        padding: 0 !important;
    }
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-form-actions .fi-btn {
        width: auto;
        min-width: 180px;
        justify-content: center;
        padding: .7rem 1.6rem;
        border-radius: 999px;
        font-size: .95rem;
        font-weight: 600;
        background: #00668f !important;
        color: #fff !important;
    }
    .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-form-actions .fi-btn:hover {
        background: #00506f !important;
    }

    @media (max-width: 560px) {
        .fi-main:has(.ds-page-marker) .fi-resource-create-record-page .fi-form-actions .fi-btn { width: 100%; }
    }
</style>

{{-- Penanda halaman: dipakai selector :has() di atas. Jangan dihapus. --}}
<div class="ds-page-marker" hidden></div>