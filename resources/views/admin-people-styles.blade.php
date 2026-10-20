<style>
        .us { display: flex; flex-direction: column; gap: 1.25rem; }
        .us-top { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
        .us-back { color: #00668f; font-weight: 600; font-size: .85rem; text-decoration: none; }
        .us-back:hover { text-decoration: underline; }
        .us-btn { border: 0; border-radius: 8px; padding: .6rem 1.1rem; font-size: .85rem; font-weight: 600; cursor: pointer; display: inline-flex; gap: .45rem; align-items: center; text-decoration: none; }
        .us-btn svg { width: 16px; height: 16px; }
        .us-btn.white { background: #fff; color: #1a1a1a; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
        .us-btn.primary { background: #00668f; color: #fff !important; } .us-btn.primary:hover { background: #00506f; }
        .us-btn.danger { background: #fde4e4; color: #b42318; } .us-btn.ghost { background: #f1eee7; color: #1a1a1a; }

        .us-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
        .us-card { background: #fff; border-radius: 12px; padding: 1rem 1.15rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .us-card .l { display: flex; justify-content: space-between; align-items: center; font-size: .7rem; font-weight: 700; letter-spacing: .05em; color: #444; text-transform: uppercase; }
        .us-card .l svg { width: 20px; height: 20px; color: #00668f; }
        .us-card .v { font-size: 2.1rem; font-weight: 700; margin-top: .5rem; line-height: 1; color: #1a1a1a; }
        .us-card .v small { font-size: .72rem; font-weight: 700; margin-left: .4rem; color: #0a7a3d; }
        .us-card .v em { font-style: normal; font-size: .72rem; font-weight: 700; margin-left: .4rem; background: #f5e26b; color: #4d3f00; border-radius: 999px; padding: .1rem .55rem; }

        .us-panel { background: #fff; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06); overflow: hidden; }
        .us-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; padding: 1rem 1.1rem; }
        .us-search { flex: 1; min-width: 220px; position: relative; }
        .us-search svg { position: absolute; left: .8rem; top: 50%; transform: translateY(-50%); width: 18px; color: #666; }
        .us-search input, .us-select, .us-in { width: 100%; border: 1px solid #e3dfd4; background: #f7f4ee; border-radius: 8px; padding: .65rem .8rem; font-size: .88rem; }
        .us-search input { padding-left: 2.4rem; } .us-select { width: auto; min-width: 190px; }
        .us-search input:focus, .us-select:focus, .us-in:focus { outline: 2px solid #00668f; background: #fff; }
        .us-pill { background: #ece8e0; border-radius: 999px; padding: .35rem .85rem; font-size: .75rem; font-weight: 700; color: #444; white-space: nowrap; }
        .us-icon-btn { border: 0; background: transparent; cursor: pointer; padding: .4rem; color: #444; } .us-icon-btn svg { width: 20px; }

        .us-wrap { overflow-x: auto; }
        .us-table { width: 100%; border-collapse: collapse; font-size: .85rem; }
        .us-table th { text-align: left; font-size: .7rem; letter-spacing: .05em; color: #444; background: #f1eee7; padding: .8rem 1rem; text-transform: uppercase; white-space: nowrap; }
        .us-table td { padding: .8rem 1rem; vertical-align: middle; border-top: 1px solid #f0ece3; }
        .us-av { width: 38px; height: 38px; border-radius: 10px; font-weight: 700; font-size: .8rem; display: inline-flex; align-items: center; justify-content: center; }
        .us-av.lg { width: 80px; height: 80px; border-radius: 14px; font-size: 1.6rem; }
        .us-name { font-weight: 600; font-size: .92rem; } .us-sub { color: #666; font-size: .72rem; margin-top: .15rem; font-family: ui-monospace, Menlo, Consolas, monospace; }
        .us-tag { display: inline-flex; align-items: center; gap: .35rem; border-radius: 999px; padding: .2rem .65rem; font-size: .72rem; font-weight: 600; white-space: nowrap; }
        .us-tag::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .t-aktif, .t-green { background: #d6f0dd; color: #0a7a3d; } .t-menunggu, .t-yellow { background: #f5e26b; color: #4d3f00; }
        .t-ditangguhkan, .t-red { background: #fde4e4; color: #b42318; } .t-blue { background: #cfe8fb; color: #00506f; } .t-gray { background: #ece8e0; color: #555; }
        .us-eye { color: #00668f; } .us-eye svg { width: 20px; }
        .us-empty { text-align: center; color: #666; padding: 2rem 1rem; }

        .us-foot { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; padding: 1rem 1.1rem; background: #f7f4ee; font-size: .82rem; color: #444; }
        .us-pg { display: flex; gap: .35rem; align-items: center; }
        .us-pg button { border: 0; background: #fff; min-width: 34px; height: 34px; border-radius: 8px; font-weight: 600; cursor: pointer; padding: 0 .6rem; }
        .us-pg button.on { background: #00668f; color: #fff; } .us-pg button[disabled] { opacity: .4; cursor: default; } .us-pg span { color: #888; }

        .us-head { background: #fff; border-radius: 14px; padding: 1.4rem 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); display: flex; gap: 1.25rem; align-items: center; flex-wrap: wrap; }
        .us-head .info { flex: 1; min-width: 260px; }
        .us-head h2 { margin: 0; font-size: 1.8rem; font-weight: 700; display: inline; margin-right: .6rem; }
        .us-meta { color: #555; font-size: .85rem; margin-top: .5rem; display: flex; flex-wrap: wrap; gap: .4rem 1.1rem; }
        .us-meta span { display: inline-flex; gap: .35rem; align-items: center; } .us-meta svg { width: 16px; }
        .us-actions { display: flex; gap: .6rem; flex-wrap: wrap; }
        .us-info { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; background: #fff; border-radius: 14px; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .us-i { display: flex; gap: .8rem; align-items: center; background: #f6f3ee; border-radius: 8px; padding: .75rem; min-width: 0; }
        .us-i .ic { width: 38px; height: 38px; border-radius: 8px; background: #f5e26b; color: #1a1a1a; padding: 9px; flex-shrink: 0; }
        .us-i .k { font-size: .66rem; font-weight: 700; letter-spacing: .05em; color: #555; text-transform: uppercase; }
        .us-i .val { font-size: .95rem; font-weight: 500; word-break: break-all; }
        .us-form { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; width: 100%; margin-top: .5rem; }
        .us-form label { font-size: .78rem; font-weight: 600; display: block; margin-bottom: .3rem; }
        .us-err { color: #b42318; font-size: .75rem; margin-top: .25rem; }
        .us-flag { background: #fdf1b0; border-radius: 10px; padding: .85rem 1.1rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; font-size: .88rem; }
        .us-sec { background: #fff; border-radius: 14px; padding: 1.4rem 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .us-sec h3 { margin: 0; font-size: 1.2rem; font-weight: 700; } .us-sec p { margin: .2rem 0 1rem; color: #666; font-size: .85rem; }
        .us-sec .us-table td, .us-sec .us-table th { padding: .85rem 1rem; } .us-sec tbody tr:nth-child(even) td { background: #f7f4ee; }

        @media (max-width: 1100px) { .us-cards { grid-template-columns: 1fr 1fr; } .us-info { grid-template-columns: 1fr; } }
        @media (max-width: 640px) { .us-cards, .us-form { grid-template-columns: 1fr; } }

        .us-crumb { font-size: .72rem; letter-spacing: .05em; color: #555; text-transform: uppercase; }
        .t-rutin { background: #f5e26b; color: #4d3f00; } .t-baru { background: #cfe8fb; color: #00506f; } .t-tidak_aktif { background: #ece8e0; color: #555; }
        .us-bar-prog { height: 6px; border-radius: 999px; background: #e9efe9; margin-top: .85rem; overflow: hidden; } .us-bar-prog i { display: block; height: 100%; background: #0a7a3d; border-radius: 999px; }
        .us-card .v.money { font-size: 1.7rem; } .us-card .hint { font-size: .74rem; color: #666; margin-top: .45rem; }
        .us-amt { font-weight: 600; white-space: nowrap; } .us-amt small { color: #777; font-weight: 500; margin-left: .3rem; }
        .us-copy { border: 0; background: transparent; cursor: pointer; padding: 0 0 0 .3rem; color: #555; } .us-copy svg { width: 15px; vertical-align: middle; }
        .us-link-all { color: #00668f; font-weight: 600; font-size: .85rem; background: none; border: 0; cursor: pointer; }
        .us-note { font-size: .8rem; color: #666; background: #f7f4ee; border-radius: 8px; padding: .6rem .9rem; }

        /* kartu statistik gaya Figma: ikon dalam kotak berwarna + lencana hijau */
        .us-chip { width: 36px; height: 36px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .us-card .l .us-chip svg { width: 20px; height: 20px; color: inherit; }
        .us-chip.blue { background: #cfe8fb; color: #00506f; } .us-chip.yellow { background: #f5e26b; color: #4d3f00; }
        .us-chip.gray { background: #ece8e0; color: #444; } .us-chip.green { background: #d6f0dd; color: #0a7a3d; }
        .us-card .v small.pill { background: #d6f0dd; color: #0a7a3d; border-radius: 6px; padding: .12rem .45rem; }

        /* dropdown: satu chevron saja */
        .us-select {
            -webkit-appearance: none; -moz-appearance: none; appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%23444' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 8 5 5 5-5'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right .75rem center; background-size: 1rem; padding-right: 2.4rem;
        }
        .us-select:focus { background-color: #fff; }

        /* subjudul satu baris + breadcrumb huruf kapital seperti Figma */
        .fi-header-subheading { max-width: none !important; }
        .fi-breadcrumbs li, .fi-breadcrumbs a, .fi-breadcrumbs span { text-transform: uppercase; letter-spacing: .05em; font-size: .72rem; }
        .fi-breadcrumbs li:last-child, .fi-breadcrumbs li:last-child * { color: #00668f; font-weight: 700; }
</style>