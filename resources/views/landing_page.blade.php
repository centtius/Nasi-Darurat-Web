<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/svg+xml" href="https://res.cloudinary.com/uklf3y6w/image/upload/v1793025807/nasi-darurat-ikon-biru.svg">
<title>Nasi Darurat | Bantuan pangan yang tercatat dan terlacak</title>
<meta name="description" content="Ajukan bantuan pangan atau salurkan donasi, lalu pantau sampai diterima.">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--y:#f5e26b;--i:#1a1f1c;--b:#00668f;--t:#4a524d;--l:#ebe6d8;--s:#fbf8f1;--bg:#fdfbf5}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;scroll-padding-top:6rem}
body{font:400 16px/1.65 Inter,system-ui,sans-serif;color:var(--i);background:var(--bg);overflow-x:hidden}
h1,h2,h3{line-height:1.2;letter-spacing:-.025em;font-weight:700}
h2{font-size:clamp(1.75rem,3.6vw,2.5rem)}
a{color:inherit;text-decoration:none}
:focus-visible{outline:3px solid var(--b);outline-offset:3px}
.w{width:min(1120px,100% - 2rem);margin:auto}
.ic{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0}
.badge{display:grid;place-items:center;width:44px;height:44px;border-radius:12px;background:var(--y);color:var(--i);flex-shrink:0}
.btn{display:inline-block;border-radius:99px;padding:.7rem 1.4rem;font-weight:600;font-size:.95rem;background:var(--y);color:var(--i);white-space:nowrap;transition:filter .15s}
.btn:hover{filter:brightness(.94)}
.btn.d{background:var(--b);color:#fff}
.btn.o{border:1px solid #ffffff55;background:none;color:#fff}

/* Navbar */
.nav{position:sticky;top:1rem;z-index:10;height:0}
nav{display:flex;align-items:center;justify-content:space-between;gap:1rem;background:#fff;color:var(--i);border:1px solid var(--l);border-radius:99px;padding:.65rem .75rem .65rem 1.25rem;box-shadow:0 10px 30px #00283c14}
.logo{display:flex;align-items:center;gap:.6rem;font-weight:700;font-size:1.1rem;white-space:nowrap;color:var(--b)}
.logo img{width:34px;height:34px;border-radius:9px}
.menu{display:flex;gap:.75rem;font-size:.95rem;color:var(--t)}
.menu a{padding:.3rem .8rem;border-radius:10px}.menu a:hover{background:#f5e26b59;color:var(--i)}
.act{display:flex;align-items:center;gap:1rem;font-size:.95rem}

/* Hero */
.hero{position:relative;background:var(--s);padding:9.5rem 0 6rem;overflow:hidden}
.map{position:absolute;inset:0;width:100%;height:100%}
.hero::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,#fbf8f1 35%,#fbf8f100 75%)}
.hero .w{position:relative;z-index:2}
.pin{position:absolute;z-index:1;width:52px;height:52px;border-radius:50% 50% 50% 4px;rotate:-45deg;background:#fff;box-shadow:0 8px 20px #00283c26;display:grid;place-items:center}
.pin span{width:36px;height:36px;border-radius:50%;background:var(--b);color:#fff;display:grid;place-items:center;rotate:45deg}
.eyebrow{font-weight:600;font-size:.8rem;color:var(--b);margin-bottom:.75rem}
h1{font-size:clamp(2.25rem,5vw,3.5rem);max-width:15ch;margin-bottom:1.25rem}
.lead{max-width:33rem;color:var(--t);margin-bottom:2rem}
.box{max-width:620px}
.tabs{display:flex;background:#fff;width:max-content;max-width:100%;border-radius:14px 14px 0 0;overflow:hidden}
.tabs button{display:flex;align-items:center;gap:.5rem;border:0;background:none;padding:.85rem 1.25rem;font:600 .85rem Inter,sans-serif;color:var(--i);cursor:pointer}
.tabs button[aria-selected=true]{background:var(--y)}
.tabs .ic{width:18px;height:18px}
.panel{background:#fff;border-radius:0 16px 16px 16px;padding:1.5rem;box-shadow:0 20px 40px #00283c14;display:flex;align-items:center;justify-content:space-between;gap:1.25rem}
[hidden]{display:none!important}
.panel h3{font-size:1rem}
.panel p{font-size:.9rem;color:var(--t)}

/* Fitur */
section{padding:5rem 0}
.feat{background:linear-gradient(135deg,var(--b),#004a68);color:#fff;border-radius:28px;padding:3.5rem 2rem 11rem;text-align:center}
.feat p{color:#e3eff4;max-width:34rem;margin:.75rem auto 0}
.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:1.25rem;margin:-8.5rem 2rem 0}
.card{background:#fff;border-radius:18px;overflow:hidden;border:1px solid var(--l);box-shadow:0 16px 36px #00283c12}
.shot{height:200px;background:var(--y);padding:1.5rem 1.5rem 0;overflow:hidden}
.screen{background:#fff;border:6px solid var(--i);border-bottom:0;border-radius:24px 24px 0 0;height:100%;padding:1rem .8rem;font-size:.75rem;line-height:1.5}
.card .txt{padding:1.25rem 1.5rem 1.5rem}
.card h3{font-size:1.15rem;margin-bottom:.4rem}
.card .txt p{color:var(--t);font-size:.9rem}
.line{border:1px solid var(--l);border-radius:10px;padding:.5rem .65rem;margin-top:.5rem;display:flex;justify-content:space-between;gap:.5rem}
.line b{font-weight:600}
.dark{background:var(--b);color:#fff;border-color:var(--b)}
.chip{background:var(--y);color:var(--i);border-radius:99px;padding:0 .55rem;font-weight:600;white-space:nowrap}

/* Cara kerja */
.split{display:grid;grid-template-columns:1.1fr .9fr;gap:4rem;align-items:center}
.sub{color:var(--t);margin:.75rem 0 2rem;max-width:32rem}
.switch{display:inline-flex;background:var(--s);border-radius:99px;padding:4px;margin-bottom:1.75rem}
.switch button{border:0;background:none;border-radius:99px;padding:.55rem 1.1rem;font:600 .85rem Inter,sans-serif;color:var(--i);cursor:pointer}
.switch button[aria-pressed=true]{background:var(--y)}
ol{list-style:none;display:grid;gap:1.5rem}
ol li{display:flex;gap:1rem}
ol h3{font-size:1.1rem}
ol p{color:var(--t);font-size:.92rem}
.stage{background:linear-gradient(transparent 16%,var(--b) 16%);border-radius:24px;display:flex;justify-content:center;padding:0 1rem;height:520px;overflow:hidden}
.phone{width:280px;max-width:100%;height:580px;background:#fff;border:9px solid var(--i);border-radius:42px;padding:1rem .9rem;font-size:.8rem;box-shadow:0 20px 45px #00283c33;position:relative}
.phone::before{content:"";display:block;width:80px;height:22px;border-radius:99px;background:var(--i);margin:-.4rem auto 1rem}
.phone h4{font-size:.85rem;margin:1.1rem 0 .25rem}
.icons{display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;text-align:center;font-size:.7rem;margin-top:.5rem}
.icons .badge{margin:0 auto .35rem}

/* Keterbukaan & kuota */
.trust{background:var(--s)}
.photo{height:400px;border-radius:24px;background:url('https://res.cloudinary.com/uklf3y6w/image/upload/v1792468653/Nasi_Darurat_Community_Relief_Distribution.png') center/cover,var(--b)}
.quota{position:relative;overflow:hidden;background:#fff;border-radius:24px;padding:2.75rem 2.25rem 2.5rem;box-shadow:0 16px 36px #00283c14;opacity:0;transform:translateY(40px);transition:opacity .7s ease,transform .7s ease,box-shadow .25s}
.quota.in{opacity:1;transform:none}
.quota.in:hover{transform:translateY(-4px);box-shadow:0 22px 44px #00283c22}
.quota::before{content:"";position:absolute;inset:0 0 auto;height:8px;background:linear-gradient(90deg,var(--y),#fff6b8,var(--y));background-size:200% 100%;transform:scaleX(0);transform-origin:left;transition:transform .9s ease .2s;animation:geser 3s linear infinite}
.quota.in::before{transform:scaleX(1)}
.quota h2,.quota p{opacity:0;transform:translateY(24px);transition:opacity .7s ease,transform .7s ease}
.quota h2{transition-delay:.5s}
.quota p{color:var(--t);margin-top:.9rem;transition-delay:.9s}
.quota.in h2,.quota.in p{opacity:1;transform:none}
.quota::after{content:"";display:block;height:5px;width:0;margin-top:1.75rem;border-radius:99px;background:var(--y);transition:width .9s ease 1.3s}
.quota.in::after{width:72px}
@keyframes geser{to{background-position:-200% 0}}

/* Unduh */
.dl{display:grid;grid-template-columns:1fr auto;gap:2rem;align-items:center;background:linear-gradient(135deg,var(--b),#004a68);color:#fff;border-radius:28px;padding:3.5rem}
.dl p{color:#e3eff4;margin:.75rem 0 1.75rem;max-width:30rem}
.qr{background:#fff;color:var(--i);border-radius:18px;padding:1.25rem;text-align:center;font-size:.82rem;font-weight:600;border-bottom:6px solid var(--y)}
#qr{width:180px;height:180px;margin:0 auto .75rem}

footer{background:var(--s);border-top:1px solid var(--l);color:var(--t);padding:3.5rem 0 1.5rem;font-size:.9rem}
.cols{display:grid;grid-template-columns:2fr 1fr 1fr 1.2fr;gap:2rem}
footer h3{color:var(--i);font-size:.95rem;margin-bottom:.9rem}
footer .logo{margin-bottom:.9rem}
footer ul{list-style:none;display:grid;gap:.5rem}
footer a:hover{color:var(--b);text-decoration:underline}
.copy{border-top:1px solid var(--l);margin-top:2.5rem;padding-top:1.5rem;text-align:center;font-size:.8rem}

/* Animasi */
@keyframes naik{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}
@keyframes turun{from{opacity:0;transform:translateY(-24px)}to{opacity:1;transform:none}}
@keyframes muncul{from{opacity:0;scale:.4}to{opacity:1;scale:1}}
@keyframes melayang{50%{translate:0 -10px}}
nav{animation:turun .7s ease both}
.hero h1,.hero .lead,.hero .box{animation:naik .8s ease both}
.hero h1{animation-delay:.15s}
.hero .lead{animation-delay:.3s}
.hero .box{animation-delay:.45s}
.pin{animation:muncul .6s cubic-bezier(.2,1.4,.4,1) both,melayang 4s ease-in-out infinite}
.pin:nth-of-type(1){animation-delay:.6s,1.2s}
.pin:nth-of-type(2){animation-delay:.8s,1.8s}
.pin:nth-of-type(3){animation-delay:1s,2.4s}
.phone{animation:melayang 5s ease-in-out infinite}
.rv{opacity:0;transform:translateY(32px);transition:opacity .7s ease,transform .7s ease;transition-delay:var(--d,0s)}
.rv.in{opacity:1;transform:none}

@media(max-width:900px){
  .menu,.act .masuk{display:none}
  .split,.cards,.dl{grid-template-columns:1fr}
  .cards{margin-inline:1rem}
  .cols{grid-template-columns:1fr 1fr}
  .dl{padding:2rem 1.5rem}
  .qr{justify-self:start}
  .pin{display:none}
  .hero::after{background:#fbf8f1cc}
  section{padding:3.5rem 0}
}
@media(max-width:560px){
  .tabs{width:100%}
  .tabs button{flex:1;flex-direction:column;padding:.7rem .25rem;font-size:.75rem}
  .panel{flex-direction:column;align-items:flex-start;border-radius:0 0 16px 16px}
  .cols{grid-template-columns:1fr}
}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}nav,.hero h1,.hero .lead,.hero .box,.pin,.phone{animation:none}.rv{opacity:1;transform:none;transition:none}.quota,.quota::before,.quota h2,.quota p{opacity:1;transform:none;transition:none;animation:none}.quota::after{width:72px;transition:none}}
</style>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="truck" viewBox="0 0 24 24"><path d="M2 6h12v10H2zM14 9h4l4 4v3h-8"/><circle cx="6" cy="17" r="2"/><circle cx="17" cy="17" r="2"/></symbol>
  <symbol id="hand" viewBox="0 0 24 24"><path d="M12 20S4 15 4 9a4 4 0 0 1 8-1 4 4 0 0 1 8 1c0 6-8 11-8 11z"/></symbol>
  <symbol id="file" viewBox="0 0 24 24"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5"/></symbol>
  <symbol id="user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></symbol>
  <symbol id="box" viewBox="0 0 24 24"><path d="M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10"/></symbol>
  <symbol id="check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></symbol>
  <symbol id="chat" viewBox="0 0 24 24"><path d="M4 4h16v12H9l-5 4z"/></symbol>
</svg>

<div class="nav">
  <div class="w">
    <nav aria-label="Utama">
      <a class="logo" href="#"><img src="https://res.cloudinary.com/uklf3y6w/image/upload/v1793025807/nasi-darurat-ikon-biru.svg" alt="">Nasi Darurat</a>
      <div class="menu"><a href="#fitur">Fitur</a><a href="#cara">Cara kerja</a><a href="#kuota">Kuota</a><a href="#unduh">Unduh</a></div>
      <div class="act"><a class="masuk" href="{{ url('/admin/login') }}">Masuk</a><a class="btn" href="#unduh">Unduh Aplikasi</a></div>
    </nav>
  </div>
</div>

<header class="hero">
  <svg class="map" aria-hidden="true">
    <defs>
      <pattern id="jalan" width="360" height="300" patternUnits="userSpaceOnUse" patternTransform="rotate(8)">
        <path d="M0 60H360M0 190H360M80 0V300M250 0V300" stroke="#fff" stroke-width="12" fill="none"/>
        <path d="M0 120H250M150 60V300M300 0V190M80 250H360M0 20H80" stroke="#ece7d9" stroke-width="3" fill="none"/>
      </pattern>
    </defs>
    <rect width="100%" height="100%" fill="url(#jalan)"/>
  </svg>
  <div class="pin" style="top:28%;right:30%"><span><svg class="ic"><use href="#truck"/></svg></span></div>
  <div class="pin" style="top:45%;right:8%"><span><svg class="ic"><use href="#box"/></svg></span></div>
  <div class="pin" style="top:72%;right:22%"><span><svg class="ic"><use href="#hand"/></svg></span></div>

  <div class="w">
    <h1>Bantuan pangan yang sampai ke yang membutuhkan</h1>
    <p class="lead">Nasi Darurat mempertemukan warga yang sedang kesulitan dengan mereka yang ingin berbagi. Setiap bantuan diverifikasi, dicatat, dan bisa dipantau.</p>

    <div class="box">
      <div class="tabs" role="tablist" aria-label="Pilih kebutuhan">
        <button type="button" role="tab" aria-selected="true" aria-controls="p1"><svg class="ic"><use href="#file"/></svg>Ajukan Bantuan</button>
        <button type="button" role="tab" aria-selected="false" aria-controls="p2"><svg class="ic"><use href="#hand"/></svg>Berdonasi</button>
        <button type="button" role="tab" aria-selected="false" aria-controls="p3"><svg class="ic"><use href="#truck"/></svg>Lacak Kiriman</button>
      </div>
      <div class="panel" role="tabpanel" id="p1">
        <div><h3>Sedang butuh bantuan?</h3><p>Daftar sebagai penerima, lakukan verifikasi, lalu ajukan lewat aplikasi.</p></div>
        <a class="btn d" href="#unduh">Mulai ajukan</a>
      </div>
      <div class="panel" role="tabpanel" id="p2" hidden>
        <div><h3>Ingin ikut membantu?</h3><p>Pilih bantuan dan posko tujuan, lalu salurkan donasi lewat aplikasi.</p></div>
        <a class="btn d" href="#unduh">Mulai donasi</a>
      </div>
      <div class="panel" role="tabpanel" id="p3" hidden>
        <div><h3>Menunggu kiriman?</h3><p>Status pengajuan dan posisi paket bisa dipantau di aplikasi.</p></div>
        <a class="btn d" href="#unduh">Buka aplikasi</a>
      </div>
    </div>
  </div>
</header>

<main>
  <section id="fitur">
    <div class="w">
      <div class="feat">
        <h2>Fitur Utama</h2>
        <p>Dirancang agar bantuan mudah diajukan, adil dibagikan, dan bisa dipertanggungjawabkan.</p>
      </div>
      <div class="cards">
        <article class="card">
          <div class="shot" aria-hidden="true"><div class="screen">
            <b>Ajukan bantuan</b>
            <div class="line"><span>Makanan siap saji</span><svg class="ic"><use href="#check"/></svg></div>
            <div class="line"><span>Bahan pokok</span></div>
          </div></div>
          <div class="txt"><h3>Pengajuan mudah</h3><p>Penerima diverifikasi berdasarkan lokasi, dengan kuota yang adil.</p></div>
        </article>
        <article class="card">
          <div class="shot" aria-hidden="true"><div class="screen">
            <b>Status kiriman</b>
            <div class="line dark"><span>Paket bantuan</span><span class="chip">Diantar</span></div>
            <div class="line"><span>Estimasi tiba</span><b>15 menit</b></div>
          </div></div>
          <div class="txt"><h3>Pelacakan kiriman</h3><p>Ikuti perjalanan paket dari posko sampai ke tangan penerima.</p></div>
        </article>
        <article class="card">
          <div class="shot" aria-hidden="true"><div class="screen">
            <b>Laporan donasi</b>
            <div class="line"><span>Donasi tercatat</span><svg class="ic"><use href="#check"/></svg></div>
            <div class="line"><span>Foto serah terima</span><svg class="ic"><use href="#check"/></svg></div>
          </div></div>
          <div class="txt"><h3>Laporan terbuka</h3><p>Donasi tercatat, dilengkapi laporan dan foto serah terima.</p></div>
        </article>
      </div>
    </div>
  </section>

  <section id="cara">
    <div class="w split">
      <div>
        <h2>Cara kerjanya</h2>
        <p class="sub">Pilih peranmu untuk melihat langkah-langkahnya.</p>
        <div class="switch">
          <button type="button" aria-pressed="true" data-l="pen">Penerima</button>
          <button type="button" aria-pressed="false" data-l="don">Donatur</button>
        </div>
        <ol id="pen">
          <li><span class="badge"><svg class="ic"><use href="#user"/></svg></span><div><h3>Daftar dan verifikasi</h3><p>Unduh aplikasi, buat akun penerima, lalu verifikasi.</p></div></li>
          <li><span class="badge"><svg class="ic"><use href="#file"/></svg></span><div><h3>Ajukan bantuan</h3><p>Pilih bantuan yang kamu perlukan.</p></div></li>
          <li><span class="badge"><svg class="ic"><use href="#truck"/></svg></span><div><h3>Pantau dan terima</h3><p>Lihat status pengiriman, lalu ambil atau terima bantuanmu.</p></div></li>
        </ol>
        <ol id="don" hidden>
          <li><span class="badge"><svg class="ic"><use href="#box"/></svg></span><div><h3>Pilih donasi</h3><p>Tentukan bantuan dan posko tujuan.</p></div></li>
          <li><span class="badge"><svg class="ic"><use href="#hand"/></svg></span><div><h3>Salurkan</h3><p>Kirim donasimu lewat aplikasi.</p></div></li>
          <li><span class="badge"><svg class="ic"><use href="#check"/></svg></span><div><h3>Lihat hasilnya</h3><p>Terima kabar saat bantuan sampai.</p></div></li>
        </ol>
      </div>
      <div class="stage">
        <div class="phone" role="img" aria-label="Contoh tampilan beranda aplikasi">
          <div class="logo"><img src="https://res.cloudinary.com/uklf3y6w/image/upload/v1793025807/nasi-darurat-ikon-biru.svg" alt="">Nasi Darurat</div>
          <h4>Kiriman berjalan</h4>
          <div class="line dark"><span>Paket bantuan</span><span class="chip">Diantar</span></div>
          <h4>Menu</h4>
          <div class="icons">
            <div><span class="badge"><svg class="ic"><use href="#file"/></svg></span>Ajukan</div>
            <div><span class="badge"><svg class="ic"><use href="#truck"/></svg></span>Lacak</div>
            <div><span class="badge"><svg class="ic"><use href="#chat"/></svg></span>Chat posko</div>
          </div>
          <h4>Kuota bulan ini</h4>
          <div class="line"><span>Bantuan</span><b>Maks. 3 kali</b></div>
          <div class="line"><span>Sembako</span><b>Maks. 2 kali</b></div>
        </div>
      </div>
    </div>
  </section>

  <section id="kuota" class="trust">
    <div class="w split">
      <div class="photo" role="img" aria-label="Penyaluran bantuan Nasi Darurat"></div>
      <div class="quota">
        <h2>Kuota yang adil, agar lebih banyak terbantu</h2>
        <p>Batas pengajuan diterapkan per pengguna setiap bulan.</p>
      </div>
    </div>
  </section>

  <section id="unduh">
    <div class="w">
      <div class="dl">
        <div>
          <h2>Unduh aplikasi Nasi Darurat</h2>
          <p>Pindai kode QR dengan kamera ponsel, pasang aplikasinya, lalu pilih peranmu sebagai penerima atau donatur.</p>
          <a class="btn" id="link" href="#unduh">Unduh aplikasi</a>
        </div>
        <div class="qr"><div id="qr"></div><span id="note">Pindai untuk unduh</span></div>
      </div>
    </div>
  </section>
</main>

<footer>
  <div class="w">
    <div class="cols">
      <div>
        <div class="logo"><img src="https://res.cloudinary.com/uklf3y6w/image/upload/v1793025807/nasi-darurat-ikon-biru.svg" alt="">Nasi Darurat</div>
        <p>Bantuan pangan darurat yang tercatat dan bisa dipantau.</p>
      </div>
      <div><h3>Jelajahi</h3><ul><li><a href="#fitur">Fitur</a></li><li><a href="#cara">Cara kerja</a></li><li><a href="#kuota">Kuota</a></li></ul></div>
      <div><h3>Akses</h3><ul><li><a href="#unduh">Unduh aplikasi</a></li><li><a href="{{ url('/admin/login') }}">Masuk admin</a></li></ul></div>
      <div><h3>Kontak</h3><ul><li><a href="mailto:admin@nasidarurat.id">admin@nasidarurat.id</a></li></ul></div>
    </div>
    <p class="copy">&copy; {{ date('Y') }} Nasi Darurat</p>
  </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
var APP_URL = ''; // isi dengan tautan unduh aplikasi (Play Store atau file APK)
if (window.QRCode) new QRCode(document.getElementById('qr'), {text: APP_URL || 'Tautan unduh Nasi Darurat belum diatur', width: 180, height: 180});
if (APP_URL) document.getElementById('link').href = APP_URL;
else document.getElementById('note').textContent = 'QR contoh, tautan belum diisi';

var tabs = document.querySelectorAll('[role=tab]');
tabs.forEach(function (b) {
  b.onclick = function () {
    tabs.forEach(function (x) {
      x.setAttribute('aria-selected', x === b);
      document.getElementById(x.getAttribute('aria-controls')).hidden = x !== b;
    });
  };
});
var roles = document.querySelectorAll('.switch button');
roles.forEach(function (b) {
  b.onclick = function () {
    roles.forEach(function (x) {
      x.setAttribute('aria-pressed', x === b);
      document.getElementById(x.dataset.l).hidden = x !== b;
    });
  };
});

var q = document.querySelector('.quota');
if ('IntersectionObserver' in window) {
  new IntersectionObserver(function (e) {
    q.classList.toggle('in', e[0].isIntersecting);
  }, {rootMargin: '0px 0px -12% 0px'}).observe(q);
} else q.classList.add('in');

/* Animasi scroll: header sampai footer */
if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion:reduce)').matches) {
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      e.target.classList.toggle('in', e.isIntersecting);
    });
  }, {rootMargin: '0px 0px -12% 0px'});
  [
    ['#fitur .feat'], ['#fitur .card'],
    ['#cara h2, #cara .sub, #cara .switch'], ['#cara li', true], ['.stage'],
    ['.photo'], ['.dl'], ['.qr'],
    ['footer .cols > div'], ['.copy']
  ].forEach(function (g) {
    document.querySelectorAll(g[0]).forEach(function (el, i) {
      if (g[1]) i = Array.prototype.indexOf.call(el.parentNode.children, el);
      el.classList.add('rv');
      el.style.setProperty('--d', (i * .12) + 's');
      io.observe(el);
    });
  });
}
</script>
</body>
</html>