# Integrasi Laporan dan Xendit

Branch `integrasi/backend-akun` menggabungkan `main` commit `e82663062fc3d4426d3320aaf4f79dd83df35ca1` (pembaruan UI dan Xendit) dengan laporan commit `6b9b822`.

## Hasil penggabungan

- Perapian dashboard, pengguna, donatur, dan penyaluran dari `main` dipertahankan. Konflik warna kartu dashboard mengikuti warna terbaru di `main`.
- Controller donasi dan webhook ditempatkan di `app/Http/Controllers/Api` sesuai namespace dan route. Relasi `Donation::items()` dilengkapi model `DonationItem`.
- Laporan menghitung donasi uang terkonfirmasi pada `COALESCE(paid_at, reviewed_at)`. Donasi barang tidak dijumlahkan sebagai dana masuk. Pembagian kebutuhan penyaluran tetap Makan, Sembako, dan Obat; penambahan pengajuan Obat pada APK/backend belum termasuk perubahan ini.
- Migrasi gateway menerima riwayat donasi manual yang sudah memiliki bukti dan verifikasi. Migrasi perbaikan tambahan juga menangani database yang sudah menjalankan versi awal migrasi gateway, tanpa menghapus record.

## Menjalankan setelah pull

1. Backup database yang sedang dipakai sebelum menjalankan migrasi.
2. Jalankan `php artisan migrate` pada database yang memang dituju. Jangan gunakan `migrate:fresh` untuk database berisi data tim.
3. Atur `XENDIT_SECRET_KEY`, `XENDIT_WEBHOOK_TOKEN`, dan bila perlu `XENDIT_BASE_URL` secara privat di environment. Konfigurasi memakai nama variabel, bukan nilai secret di source code.
4. Seeder demo `UserSeeder`, `DonorSeeder`, dan `DistributionSeeder` memiliki langkah pembersihan data contoh. Ketiganya tidak dijalankan selama penggabungan ini dan tidak perlu dijalankan untuk mengaktifkan fitur Laporan.

Nilai yang menyerupai secret pernah tersimpan pada konfigurasi di commit `main` sumber. Pemilik kredensial perlu memeriksa dan merotasi secret terkait jika benar merupakan kredensial aktif. Riwayat Git tidak ditulis ulang dalam penggabungan ini.

## Verifikasi

Laporan diuji dengan database SQLite dalam memori. Register/login, panel admin, serta alur invoice dan callback Xendit diuji pada salinan PostgreSQL dengan transaksi yang di-rollback. Panggilan Xendit menggunakan respons tiruan, bukan pembayaran sungguhan. Pengujian ini tidak menyatakan bahwa kredensial merchant, URL callback publik, atau pembayaran live sudah siap.

Data PostgreSQL lama tidak dimigrasikan atau di-seed dalam pekerjaan ini. Pengujian lokal memakai database salinan `nasi_darurat_web_merge_20261102`. Pemeriksaan sebelum/sesudah memastikan semua 176 baris asli pada 22 tabel tetap sama; kolom baru dan catatan migrasi ditambahkan hanya pada salinan.
