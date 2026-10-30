# Integrasi ZIP Web - 30 Oktober 2026

## Sumber

- File kiriman: `nasi-darurat-backend.zip`.
- SHA-256: `23841d8b0689c5bd0b6f24bb8ab8071f215c0a6b8509aeafa4958da568f1a17f`.
- Git di dalam ZIP: `0d7a172d595aac14fd52b5e7fc836b185b253a08`.
- Integrasi sebelum penggabungan: `3aaf7d729d6ff216afec364403f134964d683ef6`.

## Perubahan yang digabung

ZIP memakai dasar Web lebih lama dari integrasi kita, tetapi mempunyai perubahan
lokal yang belum dicommit pada `resources/views/admin-dashboard.blade.php`.
Perubahan itu diambil seluruhnya: kartu Donasi Masuk berwarna hijau, penyesuaian
badge/ikon/tombol, dan penyederhanaan keterangan saat grafik belum berisi data.
Dashboard kita sebelumnya identik dengan versi dasar file tersebut, sehingga
perubahan lokal dari teman dapat diterapkan tanpa konflik isi.

Seluruh 184 file sumber dari ZIP tersedia dalam integrasi. Sebanyak 172 file sudah
identik sebelum penggabungan. Dari 12 perbedaan, dashboard mengambil versi ZIP;
11 lainnya mempertahankan pembaruan integrasi kita, termasuk login terbaru,
controller API, trust proxy Docker, dokumentasi, dan tes yang sudah diperbarui.
Semua migrations, seeders, model, dan dependency Web tetap tersedia.

198 file yang terlacak Git sebelum penggabungan tetap ada: 197 tidak berubah,
dan hanya dashboard di atas yang berubah. Docker dan API akun tetap dipertahankan.
File `.env`, konfigurasi privat, serta file aplikasi di storage tidak disalin dari
ZIP atau ditimpa. Arsip asli dan Git bundle sebelum perubahan disimpan di folder
kerja lokal untuk pemulihan.

## Database

ZIP berisi migrations dan seeders, tetapi tidak memuat backup isi PostgreSQL
(format SQL, custom PGDMP, atau SQLite). Pengguna mengonfirmasi hanya ZIP ini yang
dikirim. Dengan demikian isi database asli di laptop teman belum dipindahkan.

Migrations menjelaskan struktur tabel; seeders menyediakan data awal/contoh.
Keduanya bukan salinan lengkap isi database yang telah diisi pada laptop teman.
Minta backup PostgreSQL `.backup` atau `.sql`, beserta file upload yang masih
direferensikan, bila perlu memindahkan isi database aslinya. Jangan menaruh backup
atau upload identitas dalam Git. Pulihkan backup berikutnya ke database baru
untuk diperiksa sebelum merencanakan penggabungan data dan pemetaan ID.

Untuk pengujian ini dibuat database terpisah `nasi_darurat_web_merge_20261030`.
24 migrations dan DatabaseSeeder awal berjalan pada database baru tersebut.
Tidak ada seeder demo dengan cleanup yang dijalankan terhadap database lama.

## Verifikasi

- PHPUnit: 21 tes, 154 assertions lulus, menggunakan database uji terpisah.
- Login dashboard hasil merge berhasil di browser pada port lokal 8003.
- Snapshot jumlah baris dan hash isi tabel untuk tiga database lokal lama identik
  sebelum/sesudah tes. Tidak ada isi database lama yang berubah saat pemeriksaan.
- Seluruh file privat dan file storage aplikasi yang sudah ada identik.
- Tidak ada file sumber Web dihapus.
- Data asli teman belum bisa diverifikasi karena backup isi database belum dikirim.
- Integrasi ini disimpan lokal; belum dipush atau dideploy otomatis.
