# Panduan backend Nasi Darurat

Project ini berisi backend Laravel yang sudah terhubung ke PostgreSQL di laptop pemilik project. Database komputer teman tidak otomatis terisi saat menerima folder project.

## Melihat database dan ERD di laptop ini

Di pgAdmin buka `Servers → PostgreSQL 18 → Databases → nasi_darurat → Schemas → public → Tables`. Klik kanan Tables lalu Refresh jika masih kosong. Akan terlihat 21 tabel: 20 dari desain dan `migrations`.

Untuk diagram aktual, klik kanan schema public atau database nasi_darurat dan pilih Generate ERD jika tersedia. Relasi token Sanctum ke users adalah polymorphic/logis, sehingga tidak muncul sebagai garis foreign key bawaan. Diagram desain lengkap ada di folder outputs sebelumnya dan `docs/ERD Lengkap.mmd`.

## Menjalankan pada laptop Windows ini

Dari folder backend gunakan PowerShell:

```powershell
.\artisan.ps1 migrate:status
.\serve.ps1
```

Server API tersedia di `http://127.0.0.1:8000/api/health`. Mengaksesnya harus menampilkan status `ok`. Perintah wrapper menggunakan PHP XAMPP dan mengaktifkan driver PostgreSQL khusus proses ini; konfigurasi global PHP tidak diubah.

Jika policy PowerShell komputer menolak script, tim bisa menjalankan PHP langsung dengan driver PostgreSQL yang sudah diaktifkan pada instalasi PHP mereka. Tidak perlu Supabase atau Docker.

## Endpoint awal

| Metode | Path | Kegunaan |
|---|---|---|
| GET | /api/health | Status server |
| POST | /api/register | email, password, password_confirmation, full_name, phone, file ktp, nik wajib 16 digit, terms_accepted=1 |
| POST | /api/login | email dan password; device_name opsional |
| GET | /api/me | Profil sendiri, donor_enabled, identity_uploaded dan ringkasan donor_application |
| POST | /api/logout | Mencabut token perangkat |
| POST | /api/donor-applications | Mengajukan Donatur pada akun yang sama, donor_terms_accepted=true |
| POST | /api/operator/donor-applications/{id}/review | Operator mengirim decision approved/rejected dan review_note |

Register menggunakan multipart/form-data agar file KTP ikut terkirim. Ukuran unggah awal maksimal 5 MiB, format JPEG/PNG/WebP; ini pilihan teknis implementasi awal. Endpoint berlogin menerima header `Authorization: Bearer TOKEN` dan `Accept: application/json`. Simpan token di penyimpanan aman aplikasi, jangan ditempel ke screenshot publik.

Status Donatur pending menunggu pemeriksaan Operator, lalu approved membuka fitur Donatur. Penolakan harus disertai alasan dan dapat diajukan ulang. Register tidak menerima role, staff_role atau account_status. Super Admin akan memakai autentikasi session web pada tahap dashboard, bukan token APK.

## Menyiapkan komputer teman

1. Siapkan PHP 8.2 atau lebih yang kompatibel Laravel 12, Composer, dan PostgreSQL. Aktifkan extension pdo_pgsql, pgsql, dan extension Laravel yang diperlukan.
2. Buat database PostgreSQL bernama nasi_darurat yang masih kosong.
3. Jalankan `composer install` dalam folder backend.
4. Salin `.env.example` ke `.env` lalu isi kredensial PostgreSQL milik komputer tersebut.
5. Jalankan `php artisan key:generate` kemudian `php artisan migrate --seed`.
6. Jalankan `php artisan serve` jika driver PostgreSQL sudah aktif di PHP mereka.

Jangan salin password PostgreSQL pemilik project ke laptop teman. Paket berbagi tidak berisi `.env`, vendor, node_modules, cache, atau upload KTP/bukti.

## Menjalankan tes dengan aman

```powershell
C:\xampp\php\php.exe -d extension=pdo_pgsql -d extension=pgsql vendor\bin\phpunit
```

Tes menggunakan database pengembangan nasi_darurat yang sudah dimigration, lalu membatalkan transaksi data uji. Jalankan pada koneksi lokal pengembangan. Tidak ada reset database otomatis. Hasil migration tidak dihapus oleh tes.

Baca `Status Implementasi.md` agar tim membedakan tabel yang sudah ada dan endpoint yang masih perlu dibuat.

Kontrak akun terbaru dan langkah upgrade tanpa reset database dijelaskan di Integrasi Web dan Backend.md serta Kontrak API Akun.md.
