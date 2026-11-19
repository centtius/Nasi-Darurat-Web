# Nasi Darurat

Pembaruan tim: [langkah setelah pull, migrasi, database bersama, dan Firebase](SETELAH-PULL.md).

Platform koordinasi donasi dan logistik bantuan darurat, dibangun dengan **Laravel** dan **PostgreSQL**.

## Status

- **Database:** selesai melalui migration (20 tabel desain, 202 kolom, 37 foreign key, ditambah tabel tracking migrations bawaan Laravel).
- **API tersedia:** akun dan pendaftaran Donatur.
- **Tahap berikutnya:** API bantuan, donasi, penyaluran, chat, pengawasan, dan dashboard Super Admin.

## Menjalankan Project

```powershell
.\serve.ps1                      # jalankan server lokal
.\artisan.ps1 migrate:status     # cek status migration
```

Setiap anggota tim memakai `.env` dan database lokal masing-masing. Kredensial database, upload KTP/bukti, dan konfigurasi vendor **tidak** disertakan dalam paket berbagi.

## Dokumentasi

- [Panduan menjalankan dan berbagi project](docs/Panduan%20Tim.md)
- [Status implementasi dan batas pengujian](docs/Status%20Implementasi.md)
- [ERD lengkap](docs/ERD%20Lengkap.mmd)
- [Spesifikasi tabel](docs/schema.json)

## Tentang Laravel

Project ini berjalan di atas [Laravel](https://laravel.com), framework web dengan sintaks yang ekspresif dan elegan. Untuk belajar lebih lanjut, lihat [dokumentasi resmi](https://laravel.com/docs) atau [Laracasts](https://laracasts.com).

Laravel dilisensikan di bawah [MIT license](https://opensource.org/licenses/MIT).

## Integrasi API akun — 27 Oktober 2026

Web terbaru `bdab3db2e45a947710435dfbb79e340143658e41` digabung selektif dengan pembaruan Backend `6832759bc65b91ec9d0da863e76e22df5b852ad0`. Tampilan login, dashboard, model User Filament, dependensi dan migration Web dipertahankan.

Register baru wajib NIK 16 digit, KTP privat dan persetujuan Syarat dan Ketentuan. Pengajuan Donatur memakai akun yang sama dan menunggu Operator. Status akun/Donatur tersedia melalui API terbaru.

- [Panduan integrasi dan menjaga data](docs/Integrasi%20Web%20dan%20Backend.md)
- [Kontrak API akun terbaru](docs/Kontrak%20API%20Akun.md)
- [Catatan sumber dan pemeriksaan file](docs/sumber-integrasi.json)

Dashboard `/admin` dan API `/api` dapat dijalankan dari aplikasi Laravel gabungan ini dengan koneksi database yang sama. Pengujian integrasi memakai database uji terpisah; memasang kode tidak otomatis melakukan deploy atau memindahkan data.
