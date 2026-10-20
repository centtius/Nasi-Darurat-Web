<style>
    .rv { display: flex; flex-direction: column; gap: 1.25rem; }
    .rv-back { color: #00668f; font-weight: 600; font-size: .85rem; text-decoration: none; }
    .rv-back:hover { text-decoration: underline; }
    .rv-queue { display: flex; justify-content: space-between; align-items: center; font-size: .8rem; color: #555; background: #f6f3ee; border-radius: 8px; padding: .5rem .9rem; }
    .rv-queue a { color: #00668f; font-weight: 600; text-decoration: none; margin-left: .9rem; }
    .rv-pill { align-self: flex-start; display: inline-flex; gap: .4rem; align-items: center; font-size: .75rem; font-weight: 700; letter-spacing: .02em; padding: .4rem .8rem; border-radius: 6px; }
    .rv-pill.yellow { background: #f5e26b; color: #3d3300; }
    .rv-ok { background: #e6f4ea; color: #0a7a3d; border-radius: 10px; padding: 1rem 1.25rem; font-size: .9rem; font-weight: 600; }

    .rv-banner { border-radius: 14px; padding: 1.4rem 1.5rem; display: flex; gap: 1.25rem; }
    .rv-banner.yellow { background: #faf1c4; } .rv-banner.red { background: #fde8e8; }
    .rv-banner-icon { width: 48px; height: 48px; border-radius: 10px; flex-shrink: 0; padding: 11px; }
    .rv-banner.yellow .rv-banner-icon { background: #f5e26b; color: #1a1a1a; } .rv-banner.red .rv-banner-icon { background: #c62828; color: #fff; }
    .rv-banner-body { flex: 1; min-width: 0; }
    .rv-banner h3 { font-size: 1.25rem; font-weight: 700; margin: 0; color: #1a1a1a; }
    .rv-banner.red h3 { color: #a31515; }
    .rv-banner p { margin: .25rem 0 0; font-size: .9rem; color: #5a1a1a; }
    .rv-banner small { display: block; margin-top: .6rem; font-size: .75rem; font-weight: 600; color: #a31515; }
    .rv-banner-head { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; align-items: flex-start; }
    .rv-sub { font-size: .85rem; color: #444; margin-top: .2rem; }
    .rv-stat { background: #fff; border-radius: 8px; padding: .5rem .9rem; font-size: .8rem; font-weight: 600; }
    .rv-stat b { color: #b42318; font-weight: 700; } .rv-stat span { color: #555; margin-left: .6rem; padding-left: .6rem; border-left: 1px solid #ddd; }
    .rv-bar { display: flex; height: 8px; border-radius: 999px; overflow: hidden; margin-top: 1rem; background: #e9e2c4; }
    .rv-bar .blue { background: #00668f; } .rv-bar .red { background: #c62828; }
    .rv-bar-legend { display: flex; justify-content: space-between; font-size: .72rem; font-weight: 600; margin-top: .35rem; color: #333; }
    .rv-bar-legend .red { color: #b42318; }
    .rv-strip { display: inline-block; background: #fff; border-radius: 4px; padding: .3rem .6rem; font-size: .75rem; font-weight: 600; margin-top: .7rem; }

    .rv-grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
    .rv-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
    .rv-grid-main { display: grid; grid-template-columns: 1.7fr 1fr; gap: 1.25rem; }
    .rv-card { background: #fff; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06); overflow: hidden; }
    .rv-card.pad { padding: 1.1rem 1.25rem; }
    .rv-card h4 { margin: 0; font-size: 1.05rem; font-weight: 700; color: #1a1a1a; }
    .rv-mini .lbl { font-size: .75rem; color: #555; font-weight: 600; }
    .rv-mini .val { font-size: 1.15rem; font-weight: 700; margin-top: .35rem; color: #1a1a1a; word-break: break-word; }
    .rv-mini .val.small { font-size: .95rem; font-weight: 600; }
    .rv-mini .hint { font-size: .78rem; color: #666; margin-top: .3rem; }

    .rv-ch { display: flex; justify-content: space-between; align-items: center; gap: .75rem; padding: 1rem 1.25rem; background: #f6f3ee; }
    .rv-ch .sub { font-size: .75rem; color: #555; }
    .rv-tag { font-size: .7rem; font-weight: 700; padding: .25rem .6rem; border-radius: 6px; white-space: nowrap; }
    .rv-body { padding: 1rem 1.25rem 1.25rem; display: flex; flex-direction: column; gap: .6rem; }
    .rv-f { background: #f6f3ee; border-radius: 8px; padding: .65rem .85rem; }
    .rv-f .l { font-size: .68rem; font-weight: 700; letter-spacing: .03em; color: #555; text-transform: uppercase; }
    .rv-f .v { font-size: .95rem; margin-top: .15rem; color: #1a1a1a; word-break: break-word; }
    .rv-f .v.mono { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: .88rem; }
    .rv-f.flag { background: #fde8e8; } .rv-f.flag .l, .rv-f.flag .v { color: #a31515; }
    .rv-f .badge { float: right; background: #c62828; color: #fff; font-size: .62rem; font-weight: 700; padding: .12rem .45rem; border-radius: 4px; }
    .rv-f .nt { font-size: .72rem; font-weight: 600; margin-top: .2rem; }
    .rv-f.row2 { display: flex; justify-content: space-between; gap: 1rem; }

    .rv-hist { background: #f6f3ee; border-radius: 8px; padding: .65rem .85rem; }
    .rv-hist .l { font-size: .68rem; font-weight: 700; color: #555; text-transform: uppercase; display: flex; justify-content: space-between; }
    .rv-hist .it { background: #fff; border-radius: 6px; padding: .5rem .65rem; margin-top: .45rem; font-size: .82rem; display: flex; justify-content: space-between; gap: .75rem; }

    .tone-yellow { background: #f5e26b; color: #4d3f00; } .tone-green { background: #d6f0dd; color: #0a7a3d; }
    .tone-red { background: #fde4e4; color: #b42318; } .tone-blue { background: #cfe8fb; color: #00506f; } .tone-gray { background: #ece8e0; color: #555; }

    .rv-table-wrap { overflow-x: auto; }
    .rv-table { width: 100%; border-collapse: collapse; font-size: .85rem; }
    .rv-table th { text-align: left; font-size: .7rem; letter-spacing: .04em; color: #555; background: #f1eee7; padding: .75rem 1rem; text-transform: uppercase; }
    .rv-table td { padding: .9rem 1rem; vertical-align: top; border-top: 1px solid #f0ece3; }
    .rv-table tr.hl td { background: #fdf7d4; }
    .rv-table .t1 { font-weight: 600; } .rv-table .t2 { color: #666; font-size: .8rem; margin-top: .15rem; }
    .rv-link { color: #00668f; font-weight: 600; text-decoration: none; font-size: .82rem; }

    .rv-panel { background: #fff; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06); padding: 1.5rem; }
    .rv-panel h3 { margin: 0; font-size: 1.2rem; font-weight: 700; color: #1a1a1a; }
    .rv-panel .sub { font-size: .85rem; color: #666; margin: .15rem 0 1rem; }
    .rv-chips { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin: .5rem 0 .75rem; font-size: .75rem; color: #555; }
    .rv-chip { border: 0; background: #f1eee7; color: #1a1a1a; font-size: .74rem; font-weight: 600; padding: .35rem .7rem; border-radius: 6px; cursor: pointer; }
    .rv-chip.red { background: #fde4e4; color: #b42318; }
    .rv-textarea { width: 100%; min-height: 84px; border: 1px solid #d9d4c8; border-radius: 8px; padding: .8rem; font-size: .88rem; background: #fdfbf6; resize: vertical; }
    .rv-textarea:focus { outline: 2px solid #00668f; outline-offset: 0; }
    .rv-actions { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #f0ece3; }
    .rv-actions .sp { flex: 1; }
    .rv-btn { border: 0; border-radius: 8px; padding: .7rem 1.2rem; font-size: .88rem; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; gap: .45rem; align-items: center; }
    .rv-btn.primary { background: #00668f; color: #fff !important; } .rv-btn.primary:hover { background: #00506f; }
    .rv-btn.danger { background: #fde4e4; color: #b42318; } .rv-btn.ghost { background: #f1eee7; color: #1a1a1a; }
    .rv-btn[disabled] { opacity: .45; cursor: not-allowed; }

    .rv-tl { list-style: none; margin: 0; padding: 0 0 0 1.4rem; position: relative; }
    .rv-tl::before { content: ''; position: absolute; left: 6px; top: 8px; bottom: 8px; width: 2px; background: #ece8e0; }
    .rv-tl li { position: relative; padding-bottom: 1.1rem; }
    .rv-tl li::before { content: ''; position: absolute; left: -1.4rem; top: 5px; width: 14px; height: 14px; border-radius: 50%; background: #9a958a; border: 3px solid #fff; box-shadow: 0 0 0 1px #ddd; }
    .rv-tl li.red::before { background: #c62828; } .rv-tl li.blue::before { background: #00668f; } .rv-tl li.green::before { background: #0a7a3d; }
    .rv-tl .tt { display: flex; justify-content: space-between; gap: 1rem; font-weight: 600; font-size: .9rem; }
    .rv-tl .tt time { font-weight: 500; font-size: .75rem; color: #666; white-space: nowrap; }
    .rv-tl .tx { font-size: .85rem; color: #555; margin-top: .15rem; }
    .rv-tl li.red .tx { background: #fde8e8; color: #7a1313; border-radius: 8px; padding: .6rem .8rem; margin-top: .4rem; }
    .rv-tl li.red .tt { color: #b42318; }

    .rv-avatar { width: 32px; height: 32px; border-radius: 8px; background: #dbe9f6; color: #00506f; font-weight: 700; font-size: .8rem; display: inline-flex; align-items: center; justify-content: center; margin-right: .5rem; }
    .rv-side-l { font-size: .68rem; font-weight: 700; letter-spacing: .04em; color: #555; text-transform: uppercase; margin: 1rem 0 .35rem; }
    .rv-pillid { background: #f1eee7; border-radius: 8px; padding: .4rem .8rem; font-size: .78rem; display: inline-flex; gap: .6rem; align-items: center; }

    @media (max-width: 1100px) { .rv-grid-4 { grid-template-columns: 1fr 1fr; } .rv-grid-main, .rv-grid-2 { grid-template-columns: 1fr; } }
    @media (max-width: 640px) { .rv-grid-4 { grid-template-columns: 1fr; } .rv-banner { flex-direction: column; } }
</style>