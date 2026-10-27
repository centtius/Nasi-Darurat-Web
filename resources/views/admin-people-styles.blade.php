{{-- resources/views/admin-people-styles.blade.php : gaya bersama halaman Donatur dan sejenisnya --}}
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

    /* ---------- Lebar & padding halaman: sama dengan dashboard dan Manajemen Pengguna ---------- */
    .fi-main:has(.us), .fi-page:has(.us) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; }
    .fi-main:has(.us) { padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; }
    .fi-header-heading { font-family: 'Inter', sans-serif; font-size: 1.75rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; overflow-wrap: anywhere; }
    .fi-header-subheading { font-family: 'Inter', sans-serif; font-size: 1rem; line-height: 1.6; color: #4a524d; max-width: none !important; }
    .fi-breadcrumbs li, .fi-breadcrumbs a, .fi-breadcrumbs span { text-transform: uppercase; letter-spacing: .05em; font-size: .72rem; }
    .fi-breadcrumbs li:last-child, .fi-breadcrumbs li:last-child * { color: #00668f; font-weight: 700; }

    .us {
        --ink: #1a1f1c; --muted: #4a524d; --line: rgba(0,0,0,.07); --cream: #faf8f1;
        --blue: #00668f; --blue-dk: #00506f; --butter: #f5e26b;
        --shadow: 0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10);
        container-type: inline-size; font-family: 'Inter', system-ui, sans-serif; color: var(--ink);
        display: flex; flex-direction: column; gap: 1.5rem; -webkit-font-smoothing: antialiased;
    }
    .us * { box-sizing: border-box; }

    /* ---------- Tombol ---------- */
    .us-top { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
    .us-back { display: inline-flex; align-items: center; gap: .4rem; color: var(--blue); font-weight: 600; font-size: .95rem; text-decoration: none; background: #fff; border: 1px solid var(--line); border-radius: 999px; padding: .45rem 1rem; box-shadow: var(--shadow); }
    .us-back:hover { background: var(--blue); color: #fff; }
    .us-btn { border: 0; border-radius: 999px; padding: .65rem 1.3rem; font-size: .95rem; font-weight: 600; cursor: pointer; display: inline-flex; gap: .45rem; align-items: center; text-decoration: none; transition: background .15s; }
    .us-btn svg { width: 18px; height: 18px; }
    .us-btn.white { background: #fff; color: var(--ink); box-shadow: 0 1px 2px rgba(0,0,0,.08); }
    .us-btn.primary { background: var(--blue); color: #fff !important; } .us-btn.primary:hover { background: var(--blue-dk); }
    .us-btn.danger { background: #fde4e4; color: #b42318; } .us-btn.danger:hover { background: #fbcfcf; }
    .us-btn.ghost { background: #f1eee7; color: var(--ink); } .us-btn.ghost:hover { background: #e8e3d8; }
    .us-btn:focus-visible, .us-back:focus-visible, .us-pg button:focus-visible, .us-eye:focus-visible { outline: 3px solid var(--butter); outline-offset: 2px; }

    /* ---------- Kartu statistik ---------- */
    .us-cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
    .us-card { position: relative; overflow: hidden; background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 1.1rem 1.2rem; box-shadow: var(--shadow); display: flex; flex-direction: column; gap: .55rem; min-width: 0; transition: transform .18s ease, box-shadow .18s ease; }
    .us-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px -10px rgba(26,31,28,.22); }
    .us-card .l { display: flex; justify-content: space-between; align-items: center; gap: .5rem; font-size: .95rem; font-weight: 600; color: #3a423d; }
    .us-card .v { display: flex; align-items: center; flex-wrap: wrap; gap: .3rem .6rem; font-size: 2.3rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.1; color: var(--ink); }
    .us-card .v.money { font-size: 1.9rem; }
    .us-card .v small { font-size: .85rem; font-weight: 600; letter-spacing: 0; color: #3a423d; }
    .us-card .v small.pill { background: #d6f0dd; color: #0a7a3d; border-radius: 999px; padding: .2rem .7rem; }
    .us-card .v em { font-style: normal; font-size: .85rem; font-weight: 600; letter-spacing: 0; background: var(--butter); color: #4d4000; border-radius: 999px; padding: .2rem .7rem; }
    .us-card .hint { font-size: .85rem; color: var(--muted); line-height: 1.45; }
    .us-bar-prog { height: 6px; border-radius: 999px; background: #e9efe9; overflow: hidden; }
    .us-bar-prog i { display: block; height: 100%; background: #0a7a3d; border-radius: inherit; }

    .us-chip { width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; flex-shrink: 0; }
    .us-chip svg, .us-card .l .us-chip svg { width: 20px; height: 20px; color: inherit; }
    .us-chip.blue { background: #cfe8fb; color: var(--blue-dk); } .us-chip.green { background: #d6f0dd; color: #0a7a3d; }
    .us-chip.yellow { background: var(--butter); color: #4d3f00; } .us-chip.gray { background: #ece8e0; color: #444; } .us-chip.red { background: #fde4e4; color: #b42318; }

    /* ---------- Panel daftar ---------- */
    .us-panel { background: #fff; border: 1px solid var(--line); border-radius: 18px; box-shadow: var(--shadow); overflow: hidden; }
    .us-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; padding: 1.1rem 1.25rem; }
    .us-search { flex: 1; min-width: 220px; position: relative; }
    .us-search svg { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); width: 18px; color: #666; }
    .us-search input, .us-select, .us-in { width: 100%; border: 1px solid #e3dfd4; background: var(--cream); border-radius: 999px; padding: .7rem 1rem; font-size: .95rem; }
    .us-in { border-radius: 12px; }
    .us-search input { padding-left: 2.6rem; } .us-select { width: auto; min-width: 190px; }
    .us-search input:focus, .us-select:focus, .us-in:focus { outline: 2px solid var(--blue); background: #fff; }
    .us-pill { display: inline-flex; align-items: center; gap: .35rem; background: #ece8e0; border-radius: 999px; padding: .4rem .95rem; font-size: .85rem; font-weight: 700; color: #3a423d; white-space: nowrap; }
    .us-icon-btn { border: 0; background: #f4f1e8; border-radius: 50%; width: 40px; height: 40px; display: grid; place-items: center; cursor: pointer; color: var(--blue); }
    .us-icon-btn:hover { background: var(--blue); color: #fff; } .us-icon-btn svg { width: 20px; }
    .us-select {
        -webkit-appearance: none; -moz-appearance: none; appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%23444' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 8 5 5 5-5'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right .85rem center; background-size: 1rem; padding-right: 2.5rem;
    }
    .us-select:focus { background-color: #fff; }

    .us-wrap { overflow-x: auto; }
    .us-table { width: 100%; border-collapse: collapse; font-size: .95rem; }
    .us-table th { text-align: left; font-size: .8rem; font-weight: 700; color: #4a524d; background: #f4f1e8; padding: .85rem 1.1rem; white-space: nowrap; text-transform: none; letter-spacing: 0; }
    .us-table td { padding: .85rem 1.1rem; vertical-align: middle; border-top: 1px solid #f0ece3; }
    .us-table tbody tr { transition: background .12s; } .us-table tbody tr:hover td { background: var(--cream); }
    .us-av { width: 42px; height: 42px; border-radius: 50%; font-weight: 700; font-size: .85rem; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .us-av.lg { width: 84px; height: 84px; font-size: 1.7rem; }
    .us-name { font-weight: 700; font-size: 1rem; }
    .us-sub { color: #5d655f; font-size: .8rem; margin-top: .1rem; font-family: inherit; font-variant-numeric: tabular-nums; }
    .us-tag { display: inline-flex; align-items: center; gap: .35rem; border-radius: 999px; padding: .25rem .75rem; font-size: .82rem; font-weight: 600; white-space: nowrap; }
    .us-tag::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .t-aktif, .t-green { background: #d6f0dd; color: #0a7a3d; }
    .t-menunggu, .t-yellow, .t-rutin { background: var(--butter); color: #4d3f00; }
    .t-ditangguhkan, .t-red { background: #fde4e4; color: #b42318; }
    .t-blue, .t-baru { background: #cfe8fb; color: var(--blue-dk); }
    .t-gray, .t-tidak_aktif { background: #ece8e0; color: #555; }
    .us-eye { display: inline-flex; align-items: center; justify-content: center; gap: .35rem; color: var(--blue); font-weight: 600; font-size: .9rem; text-decoration: none; background: #e4effa; border-radius: 999px; min-width: 38px; height: 38px; padding: 0 .75rem; white-space: nowrap; }
    .us-eye:hover { background: var(--blue); color: #fff; } .us-eye svg { width: 20px; }
    .us-empty { text-align: center; color: #666; padding: 2.5rem 1rem; }
    .us-amt { font-weight: 700; white-space: nowrap; } .us-amt small { color: #5d655f; font-weight: 500; margin-left: .3rem; }

    .us-foot { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; padding: 1rem 1.25rem; background: var(--cream); font-size: .9rem; color: #3a423d; }
    .us-pg { display: flex; gap: .35rem; align-items: center; flex-wrap: wrap; }
    .us-pg button { border: 1px solid var(--line); background: #fff; min-width: 36px; height: 36px; border-radius: 999px; font-weight: 600; cursor: pointer; padding: 0 .8rem; }
    .us-pg button.on { background: var(--blue); color: #fff; border-color: var(--blue); } .us-pg button[disabled] { opacity: .4; cursor: default; } .us-pg span { color: #888; }

    /* ---------- Detail profil ---------- */
    .us-head { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 1.5rem; box-shadow: var(--shadow); display: flex; gap: 1.25rem; align-items: center; flex-wrap: wrap; }
    .us-head .info { flex: 1; min-width: 260px; }
    .us-head h2 { margin: 0; font-size: 1.8rem; font-weight: 700; display: inline; margin-right: .6rem; }
    .us-meta { color: #4a524d; font-size: .95rem; margin-top: .6rem; display: flex; flex-wrap: wrap; gap: .4rem 1.25rem; }
    .us-meta span { display: inline-flex; gap: .4rem; align-items: center; } .us-meta svg { width: 18px; }
    .us-actions { display: flex; gap: .6rem; flex-wrap: wrap; }
    .us-avw { position: relative; display: inline-flex; flex-shrink: 0; }
    .us-chk { position: absolute; right: -4px; bottom: -4px; width: 28px; height: 28px; padding: 4px; border-radius: 50%; background: #0a7a3d; color: #fff; border: 3px solid #fff; }

    .us-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 1.1rem; box-shadow: var(--shadow); }
    .us-i { display: flex; gap: .9rem; align-items: center; background: #f6f3ee; border-radius: 14px; padding: .9rem; min-width: 0; }
    .us-i.wide { grid-column: 1 / -1; align-items: flex-start; }
    .us-i .ic { width: 42px; height: 42px; border-radius: 50%; background: var(--butter); color: var(--ink); padding: 10px; flex-shrink: 0; }
    .us-i .k { font-size: .8rem; font-weight: 700; color: #4a524d; letter-spacing: 0; text-transform: none; }
    .us-i .val { font-size: 1.05rem; font-weight: 600; overflow-wrap: anywhere; line-height: 1.45; margin-top: .1rem; }
    .us-copy { border: 0; background: #fff; border-radius: 999px; cursor: pointer; color: var(--blue); min-width: 28px; height: 28px; padding: 0 .4rem; display: inline-flex; align-items: center; justify-content: center; gap: .25rem; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    .us-copy:hover { background: var(--blue); color: #fff; } .us-copy svg { width: 15px; }

    .us-form { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; width: 100%; margin-top: .5rem; }
    .us-form label { font-size: .9rem; font-weight: 600; display: block; margin-bottom: .3rem; }
    .us-err { color: #b42318; font-size: .85rem; margin-top: .25rem; }
    .us-flag { background: #fdf1b0; border-radius: 14px; padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; font-size: .95rem; }
    .us-sec { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 1.5rem; box-shadow: var(--shadow); }
    .us-sec h3 { margin: 0; font-size: 1.3rem; font-weight: 700; } .us-sec p { margin: .2rem 0 1rem; color: #4a524d; font-size: .95rem; }
    .us-sec .us-wrap { border-radius: 12px; border: 1px solid #f0ece3; }
    .us-sec .us-table td, .us-sec .us-table th { padding: .85rem 1.1rem; } .us-sec tbody tr:nth-child(even) td { background: var(--cream); }
    .us-link-all { color: var(--blue); font-weight: 600; font-size: .9rem; background: none; border: 0; cursor: pointer; }
    .us-link-all:hover { text-decoration: underline; }
    .us-note { font-size: .9rem; color: #4a524d; background: var(--cream); border-radius: 12px; padding: .75rem 1rem; line-height: 1.5; }
    .us-crumb { font-size: .75rem; letter-spacing: .05em; color: #555; text-transform: uppercase; }

    /* ---------- Responsif mengikuti lebar area konten ---------- */
    @container (max-width: 1000px) { .us-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @container (max-width: 560px) { .us-cards, .us-form { grid-template-columns: minmax(0, 1fr); } .us-head h2 { font-size: 1.5rem; } }
    @media (prefers-reduced-motion: reduce) { .us-card { transition: none; } .us-card:hover { transform: none; } }
</style>