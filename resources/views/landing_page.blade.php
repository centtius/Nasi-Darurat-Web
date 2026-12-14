<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/svg+xml" href="{{ asset('brand/nasi-darurat.svg') }}">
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
.card .txt{padding:1.25rem 1.5rem 1.5rem}
.card h3{font-size:1.15rem;margin-bottom:.4rem}
.card .txt p{color:var(--t);font-size:.9rem}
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
.trust{background:var(--s)}
/* Unduh */
.dl{display:grid;grid-template-columns:1.05fr 1fr;gap:2rem;align-items:center;color:#fff;border-radius:32px;padding:3.5rem}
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

@media(max-width:900px){
  .menu,.act .masuk{display:none}
  .split,.cards,.dl{grid-template-columns:1fr}
  .cards{margin-inline:1rem}
  .cols{grid-template-columns:1fr 1fr}
  .dl{padding:2rem 1.5rem}
  .qr{justify-self:start}
  section{padding:3.5rem 0}
}
@media(max-width:560px){
  .tabs{width:100%}
  .tabs button{flex:1;flex-direction:column;padding:.7rem .25rem;font-size:.75rem}
  .panel{flex-direction:column;align-items:flex-start;border-radius:0 0 16px 16px}
  .cols{grid-template-columns:1fr}
}
/* Layar hasil render aplikasi Flutter */
.hero{padding:7.75rem 0 4.5rem}
.hero .w{display:grid;grid-template-columns:1.35fr 1fr;gap:2rem;align-items:center}
.hero-copy{min-width:0}
h1{font-size:clamp(2.2rem,4.45vw,3.45rem);line-height:1.13;letter-spacing:-.045em}
h1 span{color:var(--b)}
.showcase{position:relative;display:grid;place-items:center;isolation:isolate}
.showcase::before{content:"";position:absolute;z-index:-1;width:95%;max-width:450px;aspect-ratio:1;border-radius:50%;background:linear-gradient(145deg,#fff4b9,#ffe165)}
.device{position:relative;width:min(62%,264px);aspect-ratio:390/844;border-radius:36px;box-sizing:content-box;overflow:hidden;background:#eefaff;border:7px solid #102e40;box-shadow:0 0 0 2px #6f828b,0 28px 50px -10px #06345042}
.device img{width:100%;height:100%;position:absolute;inset:0;display:block;opacity:0;transform:translateX(10%);transition:opacity .32s ease,transform .46s cubic-bezier(.2,.8,.2,1)}
.device img.active{opacity:1;transform:none}
.showcase .device{transform:rotate(4deg)}
.showcase .pin{z-index:1;pointer-events:none}
.pin.truck{top:18%;left:3%}
.pin.gift{top:42%;right:2%}
.pin.heart{bottom:12%;left:7%}
.pin.heart span{color:var(--i);background:var(--y)}
.tabs button,.switch button,.btn{transition:background-color .2s,transform .2s,filter .2s}
.tabs button:hover,.switch button:hover{background:#fff4bf}
.btn:hover{transform:translateY(-2px)}
.shot{height:290px;background:#ffed96;overflow:hidden;padding-top:2rem}
.card:nth-child(2) .shot{background:#a8edff}
.card:nth-child(3) .shot{background:#c9f4e5}
.shot img,.photo img{display:block;width:min(82%,255px);margin:auto;border:5px solid #102e40;border-radius:27px;box-shadow:0 12px 25px #00365524;transition:transform .5s cubic-bezier(.2,.8,.2,1)}
.card:hover .shot img{transform:translateY(-12px)}
.stage,.photo{display:grid;place-items:center;border-radius:28px;padding:2rem 0;background:linear-gradient(150deg,#c0f2ff,#67ddfc)}
.stage .device{width:min(72%,232px)}
.photo{position:relative;isolation:isolate;overflow:hidden;padding:0;height:430px;background:repeating-radial-gradient(circle at 45% 63%,transparent 0 44px,#fff6 45px 46px),linear-gradient(140deg,#fff0a4,#ffdc59)}
.photo img{position:absolute;top:9%;width:min(66%,285px);transform:rotate(-7deg);border-width:7px;border-radius:34px;box-shadow:0 18px 36px #55370033}
.stamp{position:absolute;width:66px;aspect-ratio:1;display:grid;place-items:center;background:#fff;color:var(--b);border-radius:22px;box-shadow:0 12px 22px #00375a25;transform:rotate(12deg)}
.stamp .ic{width:52%;height:52%}
.calendar{top:16%;right:12%}
.love{bottom:15%;left:12%;transform:rotate(-12deg);color:#fff;background:var(--b)}
.love .ic,.dl-art .ic{fill:currentColor;stroke:none}
.spark{position:absolute;width:34px;height:34px;color:white;top:26%;left:9%}
.section-tag{display:inline-flex;align-items:center;gap:.55rem;color:var(--b);text-transform:uppercase;font-size:.76rem;letter-spacing:.12em;font-weight:700;margin-bottom:1rem}
.section-tag::before{content:"";width:22px;height:4px;background:var(--y);border-radius:2px}
.quota h2 span{color:var(--b)}
.quota p{color:var(--t);margin-top:1rem;max-width:42ch}
.limits{display:flex;gap:clamp(1rem,3vw,3rem);margin:1.6rem 0 1rem}
.limits div+div{padding-left:clamp(1rem,3vw,3rem);border-left:1px solid #ddd6c3}
.limits dt{display:flex;align-items:center;gap:.45rem;color:var(--t);font-size:.9rem;font-weight:500}
.limits .ic{width:19px;height:19px;color:var(--b)}
.limits dd{font-size:clamp(1.6rem,3vw,2.25rem);font-weight:700;letter-spacing:-.04em;color:var(--b)}
.quota small{display:block;color:var(--t);line-height:1.5}
.dl{isolation:isolate;overflow:hidden;position:relative;background:radial-gradient(ellipse at 95% 100%,#009ac8,transparent 59%),linear-gradient(120deg,#004565,#0078a4)}
.dl::before{content:"";position:absolute;inset:0;z-index:-1;background:repeating-radial-gradient(circle at 80% 80%,transparent 0 59px,#ffffff20 60px 61px);mask-image:linear-gradient(90deg,transparent 15%,black)}
.dl .section-tag{color:#c2f3ff}
.dl h2 span{color:#ffe56b}
.dl .btn{display:inline-flex;align-items:center;gap:.65rem;border:0;font-family:inherit;font-weight:700;background:#ffe264;padding:.9rem 1.6rem;box-shadow:0 5px 0 #dcad29}
.dl .btn:disabled{opacity:1;cursor:not-allowed;transform:none;filter:none}
#download-note{display:block;margin-top:1.12rem;color:#cef1ff}
.qr{justify-self:center}
.dl-art{align-self:end;position:relative;width:min(100%,460px);aspect-ratio:1.25;margin:0 auto -3.5rem}
.dl-art::before{content:"";position:absolute;width:96%;aspect-ratio:1;border-radius:50%;background:linear-gradient(135deg,#fff5b7,#ffdc55 60%);left:3%;top:27%}
.dl-art img{position:absolute;display:block;width:48%;border:6px solid #102e40;border-radius:14% / 7%;box-shadow:0 20px 36px #00283c55;transition:transform .55s cubic-bezier(.2,.8,.2,1)}
.dl-back{right:7%;top:12%;transform:rotate(11deg)}
.welcome{left:10%;top:3%;transform:rotate(-9deg)}
.dl-art:hover .dl-back{transform:rotate(13deg) translateY(-12px)}
.dl-art:hover .welcome{transform:rotate(-11deg) translateY(-5px)}
.dl-art .stamp{top:44%;right:-2%;color:#ffca2b}
.dl-art .spark{top:5%;left:73%;color:var(--y)}
@media(prefers-reduced-motion:no-preference){
  @keyframes hadir{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
  @keyframes pop{from{opacity:0;scale:.6}to{opacity:1;scale:1}}
  @keyframes apung{50%{translate:0 -8px}}
  .stamp{animation:apung 5s ease-in-out infinite}
  .love{animation-delay:-2s}
  .spark{animation:apung 3.5s ease-in-out infinite}
  nav,.hero h1,.hero .lead,.hero .box,.showcase{animation:hadir .6s cubic-bezier(.2,.8,.2,1) both}
  .hero .lead{animation-delay:.08s}
  .hero .box{animation-delay:.16s}
  .showcase{animation-delay:.12s}
  .pin{animation:pop .5s .4s both,apung 4s .9s ease-in-out infinite}
  .pin.gift{animation-delay:.55s,1.4s}
  .pin.heart{animation-delay:.7s,1.9s}
  .panel:not([hidden]),ol:not([hidden]) li{animation:hadir .36s ease both}
  ol li:nth-child(2){animation-delay:.06s}
  ol li:nth-child(3){animation-delay:.12s}
  .rv{opacity:0;transform:translateY(20px);transition:opacity .52s ease,transform .6s cubic-bezier(.2,.8,.2,1);transition-delay:var(--d,0s)}
  .rv.in{opacity:1;transform:none}
}
@media(max-width:1000px){
  .hero .w{grid-template-columns:1.5fr 1fr;gap:1rem}
  .tabs button{padding:.8rem}
  .panel{padding:1rem;gap:.7rem}
  .pin.gift{right:-3%}
  .pin.heart,.pin.truck{left:-3%}
}
@media(max-width:900px){
  .hero .w{grid-template-columns:minmax(0,1fr);gap:2.5rem}
  .hero-copy{width:min(100%,620px);margin:auto}
  .showcase{width:min(100%,420px);margin:auto}
  .showcase .pin{display:grid}
  .pin.gift{right:0}
  .pin.heart,.pin.truck{left:0}
  .hero{padding:8rem 0 3rem}
  .hero::after{background:linear-gradient(var(--s) 30%,transparent)}
  .cards{max-width:460px;margin-inline:auto}
  .split{gap:2rem}
  .dl-art{margin-bottom:-2rem}
  .dl{grid-template-columns:minmax(0,1fr)}
  .quota,.dl-copy{max-width:540px;margin:auto}
  .trust .split{grid-template-columns:minmax(0,1fr)}
  .photo{width:min(100%,540px);margin:auto}
}
@media(max-width:560px){
  .nav nav{gap:.4rem;padding:.55rem .65rem}
  nav .logo,nav .btn{font-size:.85rem}
  nav .btn{padding:.6rem .75rem}
  .hero{padding-top:6.5rem}
  .showcase .device{border-radius:28px}
  .panel .btn{width:100%;text-align:center}
  .panel{min-height:168px}
  .tabs button{min-width:0;gap:.35rem;font-size:clamp(.66rem,3vw,.75rem)}
  .photo{height:clamp(280px,95vw,400px)}
  .stamp{width:46px;border-radius:14px}
  .calendar{right:6%}
  .love{left:5%}
  .spark{width:22px;height:22px}
  .dl-art img,.photo img{border-width:4px}
  .dl .section-tag{font-size:.64rem}
  .limits dt{font-size:.8rem}
  .dl h2{font-size:clamp(1.45rem,6.6vw,2rem)}
  .cards{margin-inline:.75rem}
}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*::before,*::after{transition:none!important;animation:none!important}}
</style>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="download" viewBox="0 0 24 24"><path d="M12 3v12m-5-5 5 5 5-5M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/></symbol>
  <symbol id="calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/></symbol>
  <symbol id="wallet" viewBox="0 0 24 24"><path d="M19 9V7H5a2 2 0 0 1 0-4h12v4M3 5v13a2 2 0 0 0 2 2h14v-4m2-5h-5a2.5 2.5 0 0 0 0 5h5z"/></symbol>
  <symbol id="spark" viewBox="0 0 32 32"><path fill="currentColor" d="M16 0Q18 14 32 16Q18 18 16 32Q14 18 0 16Q14 14 16 0"/></symbol>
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
      <a class="logo" href="#"><img src="{{ asset('brand/nasi-darurat.svg') }}" alt="">Nasi Darurat</a>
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
  <div class="w">
    <div class="hero-copy">
    <h1>Bantuan pangan untuk <span>yang membutuhkan</span></h1>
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
        <div><h3>Ingin ikut membantu?</h3><p>Tentukan nominal donasi dan pilih metode pembayaran di aplikasi.</p></div>
        <a class="btn d" href="#unduh">Mulai donasi</a>
      </div>
      <div class="panel" role="tabpanel" id="p3" hidden>
        <div><h3>Menunggu kiriman?</h3><p>Cek status pengajuan dan perkembangan pengiriman Sembako di aplikasi.</p></div>
        <a class="btn d" href="#unduh">Buka aplikasi</a>
      </div>
    </div>
    </div>
    <div class="showcase">
      <div class="device">
          <img src="{{ asset('images/apk/04-beranda.png') }}" alt="Beranda Penerima di aplikasi Nasi Darurat" class="active" width="780" height="1688">
          <img src="{{ asset('images/apk/08-donatur.png') }}" alt="Beranda Donatur di aplikasi Nasi Darurat" aria-hidden="true" width="780" height="1688">
          <img src="{{ asset('images/apk/13-lacak.png') }}" alt="Status bantuan di aplikasi Nasi Darurat" aria-hidden="true" width="780" height="1688">
        </div>
      <div class="pin truck" aria-hidden="true"><span><svg class="ic"><use href="#truck"/></svg></span></div>
      <div class="pin gift" aria-hidden="true"><span><svg class="ic"><use href="#box"/></svg></span></div>
      <div class="pin heart" aria-hidden="true"><span><svg class="ic"><use href="#hand"/></svg></span></div>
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
          <div class="shot"><img loading="lazy" src="{{ asset('images/apk/05-bantuan.png') }}" alt="Layar aplikasi untuk ajukan bantuan"></div>
          <div class="txt"><h3>Ajukan bantuan</h3><p>Pilih dana makan, Sembako, atau obat sesuai kebutuhanmu.</p></div>
        </article>
        <article class="card">
          <div class="shot"><img loading="lazy" src="{{ asset('images/apk/15-donasi.png') }}" alt="Layar aplikasi untuk salurkan donasi"></div>
          <div class="txt"><h3>Salurkan donasi</h3><p>Pilih nominal dan lihat pembagian dana untuk bantuan reguler dan Jumat Berkah.</p></div>
        </article>
        <article class="card">
          <div class="shot"><img loading="lazy" src="{{ asset('images/apk/13-lacak.png') }}" alt="Layar aplikasi untuk pantau bantuan"></div>
          <div class="txt"><h3>Pantau bantuan</h3><p>Cek status pengajuanmu atau hubungi operator lewat chat.</p></div>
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
          <li><span class="badge"><svg class="ic"><use href="#box"/></svg></span><div><h3>Pilih donasi</h3><p>Tentukan nominal donasi di halaman Donasi Sekarang.</p></div></li>
          <li><span class="badge"><svg class="ic"><use href="#hand"/></svg></span><div><h3>Salurkan</h3><p>Kirim donasimu lewat aplikasi.</p></div></li>
          <li><span class="badge"><svg class="ic"><use href="#check"/></svg></span><div><h3>Lihat hasilnya</h3><p>Buka Laporan Donasi untuk melihat penggunaan dana.</p></div></li>
        </ol>
      </div>
      <div class="stage">
        <div class="device">
          <img src="{{ asset('images/apk/04-beranda.png') }}" alt="Beranda Penerima di aplikasi Nasi Darurat" class="active" width="780" height="1688">
          <img src="{{ asset('images/apk/08-donatur.png') }}" alt="Beranda Donatur di aplikasi Nasi Darurat" aria-hidden="true" width="780" height="1688">
        </div>
      </div>
    </div>
  </section>

  <section id="kuota" class="trust">
    <div class="w split">
      <div class="photo">
        <img loading="lazy" src="{{ asset('images/apk/05-bantuan.png') }}" alt="Pilihan dana makan, Sembako, dan obat di aplikasi">
        <span class="stamp calendar" aria-hidden="true"><svg class="ic"><use href="#calendar"/></svg></span>
        <span class="stamp love" aria-hidden="true"><svg class="ic"><use href="#hand"/></svg></span>
        <svg class="spark" aria-hidden="true"><use href="#spark"/></svg>
      </div>
      <div class="quota">
        <span class="section-tag">Kuota bantuan</span>
        <h2>Kuota yang adil, <br>lebih banyak <span>terbantu.</span></h2>
        @if ($policy)
          <p>Setiap penerima punya kuota reguler agar bantuan bisa menjangkau lebih banyak orang.</p>
          <dl class="limits">
            <div><dt><svg class="ic" aria-hidden="true"><use href="#calendar"/></svg>Per bulan</dt>
              <dd>{{ $policy->monthly_request_limit }} kali</dd></div>
            <div><dt><svg class="ic" aria-hidden="true"><use href="#wallet"/></svg>Per pengajuan</dt>
              <dd>Rp{{ number_format($policy->max_request_cost, 0, ',', '.') }}</dd></div>
          </dl>
          <small>Batas per pengajuan sudah termasuk ongkir atau biaya transfer.</small>
        @else
          <p>Buka menu <strong>Ajukan bantuan</strong> untuk melihat batas nominal dan jumlah pengajuan per bulan sebelum mengisi formulir.</p>
        @endif
      </div>
    </div>
  </section>

  @php($download = config('services.apk.download_url'))
  <section id="unduh">
    <div class="w">
      <div class="dl">
        <div class="dl-copy">
          <span class="section-tag">Nasi Darurat untuk Android</span>
          <h2>Satu aplikasi untuk <br><span>saling membantu.</span></h2>
          <p>Ajukan bantuan, pantau kiriman, atau berbagi lewat donasi langsung dari ponselmu.</p>
          @if ($download)
            <a class="btn" href="{{ $download }}"><svg class="ic" aria-hidden="true"><use href="#download"/></svg>Unduh aplikasi</a>
          @else
            <button class="btn" type="button" disabled aria-describedby="download-note"><svg class="ic" aria-hidden="true"><use href="#download"/></svg>Unduh aplikasi</button>
            <small id="download-note">Tautan unduhan belum tersedia.</small>
          @endif
        </div>
        @if ($download)
          <div class="qr"><div id="qr"></div>Pindai untuk unduh</div>
        @else
          <div class="dl-art">
            <img class="dl-back" loading="lazy" src="{{ asset('images/apk/08-donatur.png') }}" alt="Beranda Donatur">
            <img class="welcome" loading="lazy" src="{{ asset('images/apk/01-welcome.png') }}" alt="Layar pembuka aplikasi Nasi Darurat">
            <svg class="spark" aria-hidden="true"><use href="#spark"/></svg>
            <span class="stamp" aria-hidden="true"><svg class="ic"><use href="#hand"/></svg></span>
          </div>
        @endif
      </div>
    </div>
  </section>
</main>

<footer>
  <div class="w">
    <div class="cols">
      <div>
        <div class="logo"><img src="{{ asset('brand/nasi-darurat.svg') }}" alt="">Nasi Darurat</div>
        <p>Bantuan pangan darurat yang tercatat dan bisa dipantau.</p>
      </div>
      <div><h3>Jelajahi</h3><ul><li><a href="#fitur">Fitur</a></li><li><a href="#cara">Cara kerja</a></li><li><a href="#kuota">Kuota</a></li></ul></div>
      <div><h3>Akses</h3><ul><li><a href="#unduh">Unduh aplikasi</a></li><li><a href="{{ url('/admin/login') }}">Masuk admin</a></li></ul></div>
      <div><h3>Kontak</h3><ul><li><a href="mailto:admin@nasidarurat.id">admin@nasidarurat.id</a></li></ul></div>
    </div>
    <p class="copy">&copy; {{ date('Y') }} Nasi Darurat</p>
  </div>
</footer>

@if ($download)
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
if (window.QRCode) new QRCode(document.getElementById('qr'), {text: @js($download), width: 180, height: 180});
</script>
@endif
<script>
function showScreen(section, index) {
  document.querySelectorAll(section + ' .device img').forEach(function (img, i) {
    img.classList.toggle('active', i === index);
    img.setAttribute('aria-hidden', i !== index);
  });
}
var tabs = document.querySelectorAll('[role=tab]');
tabs.forEach(function (b, index) {
  b.onclick = function () {
    showScreen('.showcase', index);
    tabs.forEach(function (x) {
      x.setAttribute('aria-selected', x === b);
      document.getElementById(x.getAttribute('aria-controls')).hidden = x !== b;
    });
  };
});
var roles = document.querySelectorAll('.switch button');
roles.forEach(function (b, index) {
  b.onclick = function () {
    showScreen('.stage', index);
    roles.forEach(function (x) {
      x.setAttribute('aria-pressed', x === b);
      document.getElementById(x.dataset.l).hidden = x !== b;
    });
  };
});

if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion:reduce)').matches) {
  const reveal = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('in');
      reveal.unobserve(entry.target);
    });
  }, {threshold: .06});
  document.querySelectorAll('.feat,.card,#cara .split > div,.photo,.quota,.dl,footer .cols').forEach(function (el) {
    if (el.classList.contains('card')) el.style.setProperty('--d', (Array.from(el.parentNode.children).indexOf(el) * 90) + 'ms');
    el.classList.add('rv');
    reveal.observe(el);
  });
}
</script>
</body>
</html>
