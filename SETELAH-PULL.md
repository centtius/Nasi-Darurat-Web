# Memasang pembaruan Web/API

Ambil `main` dari Gitea `Nasi-Darurat/Nasi-Darurat-Web`. Periksa `git remote -v`; nama remote dapat berbeda antar laptop. Simpan perubahan lokal sebelum pull.

```sh
git pull --ff-only <remote-gitea> main
composer install
php artisan migrate
php artisan config:clear
```

## Sinkronisasi pembayaran dan pengiriman

Jalankan satu scheduler Laravel di server dengan `php artisan schedule:work` atau cron `schedule:run` tiap menit. Arahkan webhook invoice Xendit ke `/api/webhook/xendit` pada URL publik server. Pastikan kunci, token webhook, dan mode akun sesuai. Halaman selesai di browser hanya mengarahkan pengguna kembali ke APK.

- `php artisan donations:sync` memeriksa invoice Xendit tertunda yang memiliki ID dan dibuat dalam tiga hari terakhir. Scheduler menjalankannya setiap lima menit. Saat pengguna membuka detail, server juga dapat memeriksa invoice lama.
- `php artisan deliveries:sync` memperbarui pengiriman aktif hingga usia 30 hari setiap 15 menit lewat ID tracking internal. Perintah ini tidak memesan kurir dan tidak mengecek ongkir. Bukti penerimaan tetap perlu ditinjau admin.

Gunakan mode uji untuk demo. Pengecekan ongkir dapat berbayar meski pemesanan disimulasikan.

Gunakan `.env` dan koneksi PostgreSQL yang memang dipakai server lokalmu. Migration menambahkan kategori bantuan dan tabel antrean/perangkat Firebase. Tidak perlu `migrate:fresh`; perintah itu akan menghapus data yang sudah ada.

## Memakai data tim yang sama

Web bersama: `https://rotunda-rectangle-cartwheel.ngrok-free.dev/admin`.
API APK: `https://rotunda-rectangle-cartwheel.ngrok-free.dev/api`.

Server Laravel dan tunnel di laptop pemilik harus tetap menyala. Membuka Web melalui localhost laptop masing-masing memakai konfigurasi database laptop tersebut. Pull kode tidak menyalin isi database dan tidak otomatis mengubah database lokal menjadi database server tim.

## Firebase pada server

APK yang mengarah ke API bersama memakai pengaturan Firebase milik server bersama. Anggota tim tidak perlu menerima kunci privat Firebase untuk menjalankan APK atau membuka Web bersama.

Jika menjalankan server Firebase sendiri, konfigurasi privat `FIREBASE_ENABLED`, `FIREBASE_PROJECT_ID`, `FIREBASE_CREDENTIALS`, dan VAPID mengikuti [panduan Firebase](firebase/README.md). `.env`, kunci privat dan database tidak dikirim ke Gitea. Jalankan `php artisan schedule:work` bersama server agar pengiriman yang sempat gagal dapat dicoba lagi. `php artisan firebase:check` memeriksa sambungan server tanpa menampilkan kunci.

## Data contoh

Seeder pengguna, Donatur, penyaluran dan chat contoh sekarang tidak mengisi data dummy. Pull tidak menghapus data database lokal. `php artisan app:clean-demo-data` hanya memeriksa data contoh yang dikenali; opsi penghapusan dijalankan terpisah sesudah backup dan peninjauan hasil. Akun staf dan data nyata dipertahankan.

## Jika halaman Pendaftaran Donatur/Filament error 500

Periksa pesan error terlebih dahulu. Jika tertulis `The "intl" PHP extension is required`, aktifkan `extension=intl` pada `php.ini` milik PHP yang benar-benar dipakai (`php --ini`), kemudian mulai ulang server. Cek dengan `php --ri intl`. Sebagai uji langsung, jalankan `php -d extension=intl artisan serve`. Launcher `serve.ps1` dan `serve.bat` Windows sudah memuat intl bersama PostgreSQL. Pull kode tidak otomatis mengubah php.ini teman satu tim. Jangan menghapus database untuk memperbaiki error ini.

## Foto KTP

Server bersama menyimpan unggahan baru sebagai aset **authenticated** di Cloudinary. APK tetap mengunggah ke API Laravel yang sama; tidak memerlukan kunci Cloudinary atau perubahan build khusus. Jalankan migration agar setiap dokumen menyimpan `ktp_disk`. Foto dan kunci server tidak ikut Git pull. Server lokal anggota tim tetap memakai disk lokal sampai dikonfigurasi sendiri. Lihat [panduan penyimpanan KTP](KTP-STORAGE.md) untuk konfigurasi, migrasi berkas lama dan akses admin.

## Pengiriman, pembayaran dan email

Jalankan `php artisan migrate` pada database backend yang melayani APK. Simpan konfigurasi berikut di lingkungan privat server.

| Layanan | Konfigurasi server | Cara mencoba |
| --- | --- | --- |
| Biteship | `BITESHIP_API_KEY` dari mode Testing dengan akses Order API, serta `BITESHIP_COURIERS` untuk daftar kurir | Pilih Pengiriman Eksternal saat mengajukan Sembako. Setelah persetujuan dan pencatatan penyaluran, buka Manajemen Penyaluran → Pengiriman Biteship. Masukkan alamat jemput, kode pos, dan berat. Cek ongkir, pilih layanan, lalu konfirmasi. Penerima bisa membuka Status Bantuan → Lacak paket Biteship. |
| Xendit | `XENDIT_SECRET_KEY`, `XENDIT_WEBHOOK_TOKEN` dari mode yang sama dan `XENDIT_PUBLIC_URL` berisi URL HTTPS publik web | Daftarkan URL callback invoice `/api/webhook/xendit` pada dashboard Xendit. Dari Donatur, buat donasi lalu tekan Bayar lewat Xendit. Status diperbarui setelah callback terverifikasi. |
| Pemulihan akun | `APP_URL` berisi alamat HTTPS publik dan mailer yang dapat mengirim ke kotak masuk, misalnya SMTP | Isi email di halaman Masuk APK dan tekan Lupa kata sandi. Tautan berlaku sekali. |

Setelah mengubah konfigurasi, jalankan `php artisan config:clear` dan muat ulang proses server. Foto bukti penerimaan disimpan di disk privat Laravel dan dapat diperiksa melalui Manajemen Penyaluran → Bukti penerimaan. Foto KTP menggunakan pengaturan Cloudinary tersendiri.
