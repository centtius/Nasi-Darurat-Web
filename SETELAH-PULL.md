# Memasang pembaruan Web/API

Ambil `main` dari Gitea `Nasi-Darurat/Nasi-Darurat-Web`. Periksa `git remote -v`; nama remote dapat berbeda antar laptop. Simpan perubahan lokal sebelum pull.

```sh
git pull --ff-only <remote-gitea> main
composer install
php artisan migrate
php artisan config:clear
```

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
