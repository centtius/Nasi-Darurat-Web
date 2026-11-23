# Status implementasi lokal

Backend menggunakan Laravel 12, PostgreSQL lokal, dan Laravel Sanctum. Database aktif bernama `nasi_darurat`. Tidak menggunakan Supabase.

## Yang sudah dibuat

- Dua puluh tabel dari desain, lengkap dengan primary key, 37 foreign key, tipe data, nullable, indeks, dan unique bersyarat.
- Satu tabel teknis tambahan `migrations` dari Laravel. Ini mencatat migration yang sudah dijalankan, bukan fitur baru aplikasi.
- Pengaturan awal `assistance_policy`: tiga bantuan biasa per bulan dan total maksimal Rp30.000 setiap bantuan.
- CHECK untuk status, jenis bantuan, data transfer/pengiriman, koordinat, bukti, keputusan, dan target laporan.
- Pemeriksaan bulan jatah menggunakan waktu pertama masuk processing dalam zona Asia/Jakarta. Trigger mencegah pemindahan bulan setelah proses dimulai.
- API register dengan KTP privat, login APK, logout, profil akun sendiri, pendaftaran Donatur, dan endpoint perpindahan role Penerima/Donatur.
- API pengajuan bantuan, daftar/detail milik Penerima, pembatalan, serta chat pengajuan. Keputusan review dilakukan melalui web.
- Batas kuota dan anggaran bantuan dapat dikelola Super Admin dari Pengaturan web dan dibaca APK melalui `GET /api/assistance-policy`.
- Review memesan satu slot kuota bulanan saat disetujui; slot yang sudah diproses tercatat pada `quota_month`. Semua review dan pengecualian kuota dilakukan Super Admin melalui web, dengan catatan pada riwayat review dan status yang dapat dibaca APK.
- Semua akun APK mulai sebagai Penerima. Setelah persetujuan Super Admin, akun yang sama dapat berpindah role antara Penerima dan Donatur. Super Admin hanya memakai web, bukan endpoint login APK; Biteship adalah integrasi eksternal, bukan role backend.
- Akun yang diblokir ditolak pada API terlindungi meskipun token sebelumnya masih ada.
- Migration `2026_11_23_000001_add_app_role_and_merge_operator_role` menambahkan `app_role`, menggabungkan Operator lama menjadi Super Admin, dan mencabut token API staf lama. Migration belum diterapkan pada database lokal; terapkan migration setelah menyiapkan backup dan jadwal deployment.

## Yang belum dibuat pada tahap ini

Alur donasi APK, penyaluran end-to-end, bukti penerimaan, pengawasan, dan tugas Ranger masih perlu dilengkapi. Tabel-tabel terkait sudah tersedia, tetapi keberadaan tabel bukan berarti alur tersebut aktif. Dashboard dan pengelolaan admin menggunakan Filament pada web yang sama dengan database API; APK Flutter tetap berada di repo terpisah.

Slot review reguler yang sudah disetujui ikut diperhitungkan agar beberapa review bersamaan tidak melewati batas bulanan; saat proses bantuan dimulai, bulan kuota dicatat dan tidak dapat dipindah. Pengecualian kuota tidak mengubah batas global untuk penerima lain. Pemeriksaan anggaran total dengan ongkir dan identitas pemilik bukti masih perlu diterapkan pada alur penyaluran.

Ranger masih opsional dan konfigurasi `RANGER_ENABLED=false`. Kedua tabel Ranger disediakan agar ERD lengkap, tetapi tidak ada endpoint tugas Ranger yang aktif. Menonaktifkan fitur tidak menghapus riwayat tabel.

## Pengujian

Tes dijalankan pada PostgreSQL lokal menggunakan transaksi yang dibatalkan pada akhir setiap tes; tidak menggunakan migrate:fresh, DROP database, atau TRUNCATE. Tidak ada akun atau transaksi contoh yang sengaja disimpan. Pengaturan kebijakan adalah satu-satunya data aplikasi awal.

Tes memeriksa struktur 20 tabel/202 kolom/37 FK, kebijakan, invalid role/FK, unique pendaftaran Donatur, batas bulan Jakarta dan ketetapan bulan, sejarah keputusan, nominal donasi yang terpisah dari batas bantuan, target laporan, pendaftaran KTP, larangan menaikkan hak saat register, token login/logout, akun diblokir, persetujuan Donatur, dan pemisahan login Super Admin.

File `.env` hanya untuk komputer ini, berisi kredensial koneksi lokal dan tidak termasuk paket yang dibagikan. Koneksi pengembangan memakai akun PostgreSQL yang sudah tersedia. Akun database dengan izin terbatas untuk deployment belum disiapkan. Akun aplikasi Super Admin dan rekening donasi sebenarnya belum dibuat.

Lingkungan eksekusi Codex melaporkan sebagian file sebagai tidak writable/readable meski operasi baca/tulis berhasil. `tools/prepare-local-cache.php` menyiapkan manifest Laravel lokal tanpa mengubah kode vendor. Pemformat otomatis Pint tidak dapat menulis file dalam sandbox ini; tes fungsional tidak bergantung padanya.

Server PHP dapat dijalankan, tetapi pemeriksaan HTTP dari sandbox ke port lokal 8000 mengalami timeout. Endpoint telah diuji melalui tes HTTP Laravel pada PostgreSQL; akses melalui browser/Flutter di luar sandbox belum terverifikasi. Server percobaan sudah dihentikan.

Pembaruan 27 Oktober: API register, persetujuan dan status Donatur dari Backend 6832759 sudah diintegrasikan. Verifikasi gabungan: 21 tes / 154 assertions; rincian ada di Integrasi Web dan Backend.md.
