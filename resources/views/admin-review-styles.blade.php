<style>
    /* ---------- Lebar & padding halaman: sama dengan dashboard & Manajemen Penerima ---------- */
    .fi-main:has(.rv), .fi-page:has(.rv) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; }
    .fi-main:has(.rv) { padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; padding-top: 1rem !important; }
    /* Sembunyikan judul bawaan Filament supaya judul kustom kita yang tampil */
    .fi-main:has(.rv) .fi-header { display: none !important; }
    .fi-main:has(.rv) .fi-page > section, .fi-main:has(.rv) .fi-page-content { row-gap: 0 !important; }

    .rv { width: 100%; margin: 0; padding: 0 0 3rem; display: flex; flex-direction: column; gap: 1.5rem; container-type: inline-size; font-family: 'Inter', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
    .rv * { box-sizing: border-box; }

    /* ---------- Baris judul: judul di kiri, tombol kembali + navigasi kasus di kanan ---------- */
    .rv-head-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; padding-top: .25rem; }
    .rv-head-row > div:first-child { flex: 1 1 320px; min-width: 0; }
    .rv-head-actions { display: flex; align-items: center; justify-content: flex-end; gap: .75rem; flex-wrap: wrap; margin-left: auto; }

    .rv-backbtn { display: inline-flex; align-items: center; gap: .5rem; padding: .65rem 1.2rem; background: #fff; border: 1px solid rgba(0,0,0,.07); border-radius: 999px; font-size: .9rem; font-weight: 700; color: #00668f; text-decoration: none; white-space: nowrap; box-shadow: 0 1px 2px rgba(26,31,28,.04), 0 6px 18px -8px rgba(26,31,28,.10); transition: background .2s, color .2s; }
    .rv-backbtn:hover { background: #f4f1e8; color: #00506f; }
    .rv-nav { display: flex; align-items: center; gap: .5rem; font-size: .9rem; color: #4a524d; white-space: nowrap; }
    .rv-navbtn { display: grid; place-items: center; width: 2.2rem; height: 2.2rem; border-radius: 50%; background: #fff; border: 1px solid #e6e1d3; font-size: 1.3rem; line-height: 1; color: #1a1f1c; text-decoration: none; transition: background .2s; }
    .rv-navbtn:hover { background: #fde4e4; }

    /* ---------- Judul & sub judul ---------- */
    .rv-head h1 { margin: 0; font-size: 1.75rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; color: #1a1f1c; overflow-wrap: anywhere; }
    .rv-head p { margin: .35rem 0 0; font-size: 1rem; line-height: 1.6; color: #4a524d; }

    .rv-back { color: #00668f; font-weight: 600; font-size: .9rem; text-decoration: none; }
    .rv-back:hover { text-decoration: underline; }
    .rv-queue { display: flex; justify-content: space-between; align-items: center; font-size: .85rem; color: #555; background: #f6f3ee; border-radius: 10px; padding: .6rem 1rem; }
    .rv-queue a { color: #00668f; font-weight: 600; text-decoration: none; margin-left: .9rem; }

    .rv-pill { align-self: flex-start; display: inline-flex; gap: .4rem; align-items: center; font-size: .72rem; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; padding: .3rem .7rem; border-radius: 999px; }
    .rv-pill.yellow { background: #f5e26b; color: #3d3300; }
    .rv-pill.red { background: #fbd0d0; color: #b42318; }
    .rv-ok { background: #fde8e8; color: #b42318; border: 1px solid #f3b4b4; border-radius: 14px; padding: 1.1rem 1.4rem; font-size: .95rem; font-weight: 600; text-align: center; }
    .rv-error { margin: .6rem 0 0; font-size: .85rem; font-weight: 600; color: #b42318; }

    /* ---------- Banner peringatan (merah) ---------- */
    .rv-banner { border-radius: 18px; padding: 1.4rem 1.5rem; display: flex; gap: 1.25rem; }
    .rv-banner.yellow { background: #faf1c4; }
    .rv-banner.red { background: #fde8e8; border: 1px solid #f3b4b4; }
    .rv-banner-icon { width: 52px; height: 52px; border-radius: 12px; flex-shrink: 0; padding: 12px; }
    .rv-banner.yellow .rv-banner-icon { background: #f5e26b; color: #1a1a1a; }
    .rv-banner.red .rv-banner-icon { background: #c62828; color: #fff; }
    .rv-banner-body { flex: 1; min-width: 0; }
    .rv-banner h3 { font-size: 1.35rem; font-weight: 700; margin: .4rem 0 .15rem; color: #1a1a1a; }
    .rv-banner.red h3 { color: #a31515; }
    .rv-banner p { margin: .25rem 0 0; font-size: .92rem; color: #5a1a1a; }
    .rv-banner small { display: block; margin-top: .6rem; font-size: .78rem; font-weight: 600; color: #a31515; }
    .rv-banner-head { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; align-items: flex-start; }
    .rv-sub { font-size: .88rem; color: #444; margin-top: .2rem; }
    .rv-banner.red .rv-sub { color: #7a1313; }
    .rv-stat { background: #fff; border-radius: 10px; padding: .55rem 1rem; font-size: .85rem; font-weight: 600; display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
    .rv-stat b { color: #b42318; font-weight: 700; }
    .rv-stat span { color: #555; padding-left: .6rem; border-left: 1px solid #ddd; }
    .rv-bar { display: flex; height: 10px; border-radius: 999px; overflow: hidden; margin-top: 1.1rem; background: #f3cccc; }
    .rv-bar .blue { background: #00668f; }
    .rv-bar .red { background: #c62828; }
    .rv-bar-legend { display: flex; justify-content: space-between; font-size: .78rem; font-weight: 600; margin-top: .45rem; color: #333; }
    .rv-bar-legend .red { color: #b42318; }
    .rv-strip { display: inline-block; background: #fff; border-radius: 6px; padding: .35rem .7rem; font-size: .78rem; font-weight: 600; margin-top: .8rem; }

    .rv-grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
    .rv-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
    .rv-grid-main { display: grid; grid-template-columns: 1.7fr 1fr; gap: 1.5rem; }
    .rv-card { background: #fff; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 14px rgba(0,0,0,.03); overflow: hidden; }
    .rv-card.pad { padding: 1.1rem 1.2rem; }
    .rv-card h4 { margin: 0; font-size: 1.05rem; font-weight: 700; color: #1a1a1a; }
    .rv-mini .lbl { font-size: .8rem; color: #6b726d; font-weight: 600; margin-bottom: .35rem; }
    .rv-mini .val { font-size: 1.15rem; font-weight: 700; color: #1a1a1a; word-break: break-word; }
    .rv-mini .val.small { font-size: .95rem; font-weight: 600; line-height: 1.4; }
    .rv-mini .hint { font-size: .8rem; color: #6b726d; margin-top: .3rem; }

    .rv-ch { display: flex; justify-content: space-between; align-items: center; gap: .75rem; padding: 1.1rem 1.25rem; background: #fff; border-bottom: 1px solid #f0ece3; }
    .rv-ch .sub { font-size: .8rem; color: #6b726d; }
    .rv-tag { font-size: .75rem; font-weight: 700; padding: .3rem .7rem; border-radius: 999px; white-space: nowrap; }
    .rv-body { padding: 1.1rem 1.5rem 1.4rem; display: flex; flex-direction: column; gap: .7rem; }
    .rv-f { background: #f6f3ee; border-radius: 10px; padding: .75rem .95rem; }
    .rv-f .l { font-size: .72rem; font-weight: 700; letter-spacing: .03em; color: #555; text-transform: uppercase; }
    .rv-f .v { font-size: .95rem; margin-top: .2rem; color: #1a1a1a; word-break: break-word; }
    .rv-f .v.mono { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: .88rem; }
    .rv-f.flag { background: #fde8e8; }
    .rv-f.flag .l, .rv-f.flag .v { color: #a31515; }
    .rv-f .badge { float: right; background: #c62828; color: #fff; font-size: .65rem; font-weight: 700; padding: .15rem .5rem; border-radius: 4px; }
    .rv-f .nt { font-size: .75rem; font-weight: 600; margin-top: .25rem; }
    .rv-f.row2 { display: flex; justify-content: space-between; gap: 1rem; }

    .rv-hist { background: #f6f3ee; border-radius: 10px; padding: .75rem .95rem; }
    .rv-hist .l { font-size: .72rem; font-weight: 700; color: #555; text-transform: uppercase; display: flex; justify-content: space-between; }
    .rv-hist .it { background: #fff; border-radius: 8px; padding: .6rem .75rem; margin-top: .5rem; font-size: .85rem; display: flex; justify-content: space-between; gap: .75rem; }

    .tone-yellow { background: #f5e26b; color: #4d3f00; }
    .tone-green  { background: #d6f0dd; color: #0a7a3d; }
    .tone-red    { background: #fde4e4; color: #b42318; }
    .tone-blue   { background: #cfe8fb; color: #00506f; }
    .tone-gray   { background: #ece8e0; color: #555; }

    .rv-table-wrap { overflow-x: auto; }
    .rv-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
    .rv-table th { text-align: left; font-size: .75rem; letter-spacing: .04em; color: #6b726d; background: #faf8f3; padding: .85rem 1.1rem; text-transform: uppercase; }
    .rv-table td { padding: .85rem 1.1rem; vertical-align: middle; border-top: 1px solid #f0ece3; }
    .rv-table tbody tr:hover td { background: #fcfaf5; }
    .rv-table tr.hl td { background: #fde8e8; }
    .rv-table .t1 { font-weight: 600; }
    .rv-table .t2 { color: #6b726d; font-size: .8rem; margin-top: .15rem; }
    .rv-link { color: #00668f; font-weight: 600; text-decoration: none; font-size: .88rem; white-space: nowrap; }
    .rv-link:hover { text-decoration: underline; }

    .rv-panel { background: #fff; border-radius: 18px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 14px rgba(0,0,0,.03); padding: 1.5rem; }
    .rv-panel h3 { margin: 0; font-size: 1.15rem; font-weight: 700; color: #1a1a1a; }
    .rv-panel .sub { font-size: .9rem; color: #6b726d; margin: .25rem 0 1.1rem; }
    .rv-chips { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin: 0 0 .9rem; font-size: .8rem; color: #555; }
    .rv-chip { border: 0; background: #f1eee7; color: #1a1a1a; font-size: .8rem; font-weight: 600; padding: .45rem .85rem; border-radius: 999px; cursor: pointer; transition: background .2s; }
    .rv-chip:hover { background: #f5e26b; }
    .rv-chip.red { background: #fde4e4; color: #b42318; }
    .rv-chip.red:hover { background: #f9caca; }
    .rv-textarea { width: 100%; min-height: 110px; border: 1px solid #e0dccf; border-radius: 12px; padding: .9rem 1rem; font-size: .95rem; background: #fdfbf6; resize: vertical; }
    .rv-textarea:focus { outline: 2px solid #00668f; outline-offset: 0; }
    .rv-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .75rem; align-items: center; margin-top: 1.25rem; padding-top: 1.25rem; border-top: 1px solid #f0ece3; }
    .rv-actions .sp { flex: 1; }
    .rv-btn { border: 0; border-radius: 12px; padding: .75rem 1.4rem; font-size: .95rem; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; gap: .5rem; align-items: center; transition: background .2s; }
    .rv-btn.primary { background: #00668f; color: #fff !important; }
    .rv-btn.primary:hover { background: #00506f; }
    .rv-btn.danger { background: #fde4e4; color: #b42318; }
    .rv-btn.danger:hover { background: #f9caca; }
    .rv-btn.ghost { background: #f1eee7; color: #1a1a1a; }
    .rv-btn[disabled] { opacity: .45; cursor: not-allowed; }

    .rv-tl { list-style: none; margin: 0; padding: 0 0 0 1.4rem; position: relative; }
    .rv-tl::before { content: ''; position: absolute; left: 6px; top: 8px; bottom: 8px; width: 2px; background: #ece8e0; }
    .rv-tl li { position: relative; padding-bottom: 1.2rem; }
    .rv-tl li::before { content: ''; position: absolute; left: -1.4rem; top: 5px; width: 14px; height: 14px; border-radius: 50%; background: #9a958a; border: 3px solid #fff; box-shadow: 0 0 0 1px #ddd; }
    .rv-tl li.red::before { background: #c62828; }
    .rv-tl li.blue::before { background: #00668f; }
    .rv-tl li.green::before { background: #0a7a3d; }
    .rv-tl .tt { display: flex; justify-content: space-between; gap: 1rem; font-weight: 600; font-size: .92rem; }
    .rv-tl .tt time { font-weight: 500; font-size: .78rem; color: #6b726d; white-space: nowrap; }
    .rv-tl .tx { font-size: .88rem; color: #555; margin-top: .2rem; }
    .rv-tl li.red .tx { background: #fde8e8; color: #7a1313; border-radius: 10px; padding: .65rem .85rem; margin-top: .45rem; }
    .rv-tl li.red .tt { color: #b42318; }

    .rv-avatar { width: 34px; height: 34px; border-radius: 10px; background: #dbe9f6; color: #00506f; font-weight: 700; font-size: .85rem; display: inline-flex; align-items: center; justify-content: center; margin-right: .5rem; }
    .rv-side-l { font-size: .72rem; font-weight: 700; letter-spacing: .04em; color: #555; text-transform: uppercase; margin: 1rem 0 .4rem; }
    .rv-pillid { background: #f1eee7; border-radius: 10px; padding: .45rem .85rem; font-size: .82rem; display: inline-flex; gap: .6rem; align-items: center; }

    @media (max-width: 1100px) {
        .rv-grid-4 { grid-template-columns: 1fr 1fr; }
        .rv-grid-main, .rv-grid-2 { grid-template-columns: 1fr; }
    }
    @media (max-width: 768px) {
        .rv { gap: 1.25rem; }
        .rv-head-row { flex-direction: column; align-items: stretch; }
        .rv-head-actions { justify-content: space-between; margin-left: 0; }
        .rv-banner { flex-direction: column; padding: 1.25rem; }
        .rv-table th, .rv-table td { padding: .8rem 1rem; }
        .rv-actions { flex-direction: column-reverse; align-items: stretch; }
        .rv-btn { justify-content: center; }
    }
    @media (max-width: 560px) { .rv-grid-4 { grid-template-columns: 1fr; } }
</style>