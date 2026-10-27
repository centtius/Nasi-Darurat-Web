<i class="nd-detail" hidden></i>
<style>
    /* ---------- Lebar & padding: sama dengan dashboard & Manajemen Penerima ---------- */
    .fi-main:has(.nd-detail), .fi-page:has(.nd-detail) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; }
    .fi-main:has(.nd-detail) { padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; font-family: 'Inter', system-ui, sans-serif; }

    .fi-main:has(.nd-detail) .fi-header-heading { font-size: 1.75rem !important; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; }
    .fi-main:has(.nd-detail) .fi-page-content { row-gap: 1.5rem !important; }

    /* Kartu section */
    .fi-main:has(.nd-detail) .fi-section { border-radius: 18px !important; box-shadow: 0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10) !important; }
    .fi-main:has(.nd-detail) .fi-section-header { padding: 1.1rem 1.5rem !important; }
    .fi-main:has(.nd-detail) .fi-section-header-heading { font-size: 1.1rem !important; font-weight: 700 !important; }
    .fi-main:has(.nd-detail) .fi-section-content { padding: 1.5rem !important; }

    /* Teks tidak terlalu kecil */
    .fi-main:has(.nd-detail) .fi-in-entry-wrp-label,
    .fi-main:has(.nd-detail) .fi-in-entry-wrp-label span { font-size: .85rem !important; font-weight: 600 !important; color: #4a524d !important; }
    .fi-main:has(.nd-detail) .fi-in-text-item,
    .fi-main:has(.nd-detail) .fi-in-text { font-size: 1rem !important; line-height: 1.55; }
    .fi-main:has(.nd-detail) .fi-in-entry-wrp { row-gap: .35rem; }
    .fi-main:has(.nd-detail) .fi-badge { font-size: .85rem !important; padding: .3rem .8rem !important; font-weight: 600 !important; }
    .fi-main:has(.nd-detail) .fi-btn { font-size: .95rem !important; }

    /* Jarak antar entri */
    .fi-main:has(.nd-detail) .fi-in-component-ctn,
    .fi-main:has(.nd-detail) .fi-sc { row-gap: 1.5rem !important; }
</style>