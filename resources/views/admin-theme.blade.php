<style>
    /* ===== Dasar (ukuran font tidak diubah global) ===== */
    .fi-body { background: #fdfbf5 !important; }
    .nd-menu-toggle { display: none; }
    .nd-sidebar-account {
        margin-top: auto; padding: 1rem .5rem 0; border-top: 1px solid rgba(0,0,0,.08);
        display: flex; align-items: center; gap: .75rem; color: var(--nd-ink);
        font-size: .9rem; font-weight: 600;
    }
    .nd-sidebar-account span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .fi-sidebar:not(.fi-sidebar-open) .nd-sidebar-account { justify-content: center; }
    .fi-sidebar:not(.fi-sidebar-open) .nd-sidebar-account > span { display: none; }
    @media (max-width: 1023px) {
        .nd-menu-toggle {
            position: fixed; left: 20px; bottom: max(18px, env(safe-area-inset-bottom)); z-index: 20;
            display: grid; place-items: center; width: 50px; height: 50px;
            border: 1px solid #ddd; border-radius: 50%; background: #fff;
            color: #00668f; box-shadow: 0 3px 14px #0001;
        }
        .nd-menu-toggle svg { width: 24px; height: 24px; }
        .nd-menu-toggle:focus-visible { outline: 3px solid #00668f; outline-offset: 2px; }
        .fi-main { padding-bottom: 3.5rem; }
    }
    .fi-main .fi-header-heading { font-size: 1.9rem !important; font-weight: 700 !important; letter-spacing: -.01em; line-height: 1.25; }

    /* ===== Logo + tulisan ===== */
    .nd-brand { display: flex; align-items: center; gap: .65rem; height: 100%; }
    .nd-brand img { height: 2.25rem; width: auto; object-fit: contain; }
    .nd-brand-text { font-size: 1.25rem; font-weight: 700; color: #00668f; letter-spacing: -.01em; white-space: nowrap; }
    /* Sidebar ciut: tulisan disembunyikan, ikon saja */
    .fi-sidebar:not(.fi-sidebar-open) .nd-brand-text { display: none; }

    /* ===== Sidebar terang ===== */
    .fi-sidebar, .fi-sidebar-nav, .fi-sidebar-header { background: #fbf8f1 !important; }
    .fi-sidebar {
        --nd-accent: #f5e26b; --nd-blue: #00668f; --nd-ink: #1a1f1c; --nd-muted: #4a524d;
        border-right: 1px solid rgba(0,0,0,.06);
        font-family: 'Inter', system-ui, sans-serif;
        transition: transform .35s cubic-bezier(.22,.8,.3,1), width .3s cubic-bezier(.22,.8,.3,1), box-shadow .3s;
    }
    .fi-sidebar-header { border-bottom: 0 !important; box-shadow: none !important; }
    .fi-sidebar.fi-sidebar-open { box-shadow: 6px 0 30px rgba(0,40,60,.08); }

    .fi-sidebar-nav { padding: 1rem .85rem !important; scrollbar-width: thin; scrollbar-color: #d9d3c2 transparent; }
    .fi-sidebar-nav ul { gap: .25rem !important; }

    /* Menu */
    .fi-sidebar-item > a,
    .fi-sidebar-item > button {
        position: relative; border-radius: 10px !important;
        padding: .6rem .85rem !important; gap: .75rem !important;
        transition: background .2s, transform .2s;
    }
    .fi-sidebar-item-label { font-size: .95rem !important; font-weight: 500 !important; color: var(--nd-ink) !important; }
    .fi-sidebar-item-icon { width: 1.3rem !important; height: 1.3rem !important; color: var(--nd-muted) !important; transition: transform .2s, color .2s; }

    /* Hover */
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-active) > a:hover,
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-active) > button:hover { background: rgba(245,226,107,.35) !important; transform: translateX(3px); }
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-active) > a:hover .fi-sidebar-item-icon { color: var(--nd-blue) !important; transform: scale(1.1); }
    .fi-sidebar-item > a:active, .fi-sidebar-item > button:active { transform: scale(.98); }
    .fi-sidebar-item > a:focus-visible, .fi-sidebar-item > button:focus-visible { outline: 2px solid var(--nd-blue); outline-offset: 2px; }

    /* Menu aktif: pil kuning seperti desain */
    .fi-sidebar-item.fi-active > a,
    .fi-sidebar-item-active > a { background: var(--nd-accent) !important; box-shadow: none; }
    .fi-sidebar-item.fi-active > a .fi-sidebar-item-label,
    .fi-sidebar-item-active > a .fi-sidebar-item-label { color: #1a1a1a !important; font-weight: 600; }
    .fi-sidebar-item.fi-active > a .fi-sidebar-item-icon,
    .fi-sidebar-item-active > a .fi-sidebar-item-icon { color: #1a1a1a !important; }

    /* Judul grup & badge */
    .fi-sidebar-group-label { font-size: .8rem !important; font-weight: 700 !important; color: var(--nd-muted) !important; }

    /* Mode ciut: ikon di tengah */
    .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item > a { justify-content: center; padding-inline: 0 !important; }
    .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-nav { padding-inline: .6rem !important; }

    @media (max-width: 1023px) { .fi-sidebar { box-shadow: 10px 0 40px rgba(0,0,0,.18); } }
    @media (prefers-reduced-motion: reduce) {
        .fi-sidebar, .fi-sidebar-item > a, .fi-sidebar-item > button, .fi-sidebar-item-icon { transition: none !important; }
    }
</style>

<script>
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
