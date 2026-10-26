{{-- resources/views/filament/sidebar-enhance.blade.php --}}
<style>
    /* ===== Dasar (dari CSS Anda yang sekarang) ===== */
    .fi-body { background: #fdfbf5 !important; }
    .fi-sidebar, .fi-sidebar-nav { background: #fbf8f1 !important; }
    .fi-topbar > nav { background: #fff !important; }
    .fi-header-heading { font-size: 1.9rem !important; font-weight: 700 !important; letter-spacing: -.01em; line-height: 1.25; }

    /* ===== Sidebar: animasi geser + menu yang lebih hidup ===== */
    .fi-sidebar {
        --nd-butter: #f5e26b; --nd-blue: #00668f; --nd-blue-dk: #00506f; --nd-ink: #1a1f1c; --nd-muted: #4a524d;
        border-right: 1px solid rgba(0,0,0,.06);
        font-family: 'Inter', system-ui, sans-serif;
        transition: transform .35s cubic-bezier(.22,.8,.3,1), width .3s cubic-bezier(.22,.8,.3,1), box-shadow .3s;
    }
    .fi-sidebar.fi-sidebar-open { box-shadow: 6px 0 30px rgba(0,40,60,.10); }

    .fi-sidebar-nav { padding: 1rem .85rem !important; scrollbar-width: thin; scrollbar-color: #d9d3c2 transparent; }
    .fi-sidebar-nav ul { gap: .3rem !important; }

    /* Menu (link/tombol di dalam item) */
    .fi-sidebar-item > a,
    .fi-sidebar-item > button {
        position: relative; border-radius: 12px !important;
        padding: .75rem .9rem !important; gap: .85rem !important;
        transition: background .2s, transform .2s, box-shadow .2s;
    }
    .fi-sidebar-item-label { font-size: 1rem !important; font-weight: 500 !important; color: var(--nd-ink) !important; }
    .fi-sidebar-item-icon { width: 1.4rem !important; height: 1.4rem !important; color: var(--nd-muted) !important; transition: transform .2s, color .2s; }

    /* Hover */
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-active) > a:hover,
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-active) > button:hover { background: rgba(245,226,107,.35) !important; transform: translateX(4px); }
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-active) > a:hover .fi-sidebar-item-icon,
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-active) > button:hover .fi-sidebar-item-icon { color: var(--nd-blue) !important; transform: scale(1.12); }
    .fi-sidebar-item > a:active, .fi-sidebar-item > button:active { transform: scale(.98); }
    .fi-sidebar-item > a:focus-visible, .fi-sidebar-item > button:focus-visible { outline: 3px solid var(--nd-blue); outline-offset: 2px; }

    /* Menu aktif: pil butter + penanda biru di kiri */
    .fi-sidebar-item.fi-active > a,
    .fi-sidebar-item-active > a { background: #f5e26b !important; box-shadow: 0 2px 8px rgba(160,130,0,.18); }
    .fi-sidebar-item.fi-active > a::before,
    .fi-sidebar-item-active > a::before {
        content: ''; position: absolute; left: -.85rem; top: 22%; bottom: 22%; width: 4px;
        border-radius: 0 4px 4px 0; background: var(--nd-blue);
    }
    .fi-sidebar-item.fi-active > a *,
    .fi-sidebar-item-active > a * { color: #1a1a1a !important; font-weight: 600; }
    .fi-sidebar-item.fi-active > a .fi-sidebar-item-icon,
    .fi-sidebar-item-active > a .fi-sidebar-item-icon { color: var(--nd-blue-dk) !important; }

    /* Judul grup */
    .fi-sidebar-group-label { font-size: .8rem !important; font-weight: 700 !important; color: var(--nd-muted) !important; text-transform: none !important; letter-spacing: .01em !important; }

    /* Mode ciut (ikon saja): ikon di tengah */
    .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item > a { justify-content: center; }

    @media (max-width: 1023px) { .fi-sidebar { box-shadow: 10px 0 40px rgba(0,0,0,.18); } }
    @media (prefers-reduced-motion: reduce) {
        .fi-sidebar, .fi-sidebar-item > a, .fi-sidebar-item > button, .fi-sidebar-item-icon { transition: none !important; }
    }
</style>

<script>
    /* Geser jari & pintasan keyboard untuk sidebar (sekali saja, tetap hidup saat pindah halaman) */
    (function () {
        if (window.__ndSidebar) return;
        window.__ndSidebar = true;

        var store = function () { return window.Alpine && window.Alpine.store('sidebar'); };
        var toggle = function () { var s = store(); if (!s) return; s.isOpen ? s.close() : s.open(); };

        // Geser dari tepi kiri untuk membuka, geser ke kiri untuk menutup
        var sx = 0, sy = 0;
        document.addEventListener('touchstart', function (e) {
            sx = e.touches[0].clientX; sy = e.touches[0].clientY;
        }, { passive: true });
        document.addEventListener('touchend', function (e) {
            var s = store(); if (!s) return;
            var dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
            if (Math.abs(dx) < 60 || Math.abs(dx) < Math.abs(dy) * 2) return;
            if (dx > 0 && sx < 40 && !s.isOpen) s.open();
            if (dx < 0 && s.isOpen) s.close();
        }, { passive: true });

        // Ctrl/Cmd + B untuk buka-tutup
        document.addEventListener('keydown', function (e) {
            if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 'b') return;
            var t = e.target;
            if (t && (/^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) || t.isContentEditable)) return;
            e.preventDefault(); toggle();
        });
    })();
</script>