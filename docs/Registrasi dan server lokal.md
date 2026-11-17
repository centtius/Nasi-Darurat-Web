# Registrasi APK dan server lokal Windows

Web `/admin` dan API `/api` sudah tersedia dalam aplikasi Laravel ini.
Keduanya menggunakan koneksi database dari `.env` server yang menjalankannya.

Gunakan `serve.bat` atau `powershell -File .\serve.ps1 -Port 8000` untuk
menjalankan server dengan PHP XAMPP. Launcher menyiapkan direktori upload
sementara yang bisa ditulis dalam proyek, batas upload 5 MB, dan log PHP
`storage/logs/php-server.log`. Notice/error PHP masuk log, bukan ke respons JSON.
Ini mencegah peringatan upload merusak hasil registrasi yang dibaca APK.

Jika server lama masih berjalan, hentikan server itu lalu jalankan launcher ini.
Tidak ada migration, seeder, penghapusan database atau reset data dalam launcher.
`.env`, file KTP, log dan data database tidak dikirim melalui Git.

Untuk perangkat tim yang memakai backend bersama, arahkan APK ke URL HTTPS
tunnel/server tersebut, diakhiri `/api`. Repo APK menyediakan `api.shared.json`
dan launcher `Jalankan APK Terhubung.cmd`. Memakai server/database lokal sendiri
berarti akun dan data juga terpisah dari server bersama.

Pemeriksaan dasar:

1. `GET /api/health`: status `ok` dan aplikasi `Nasi Darurat`.
2. Registrasi dengan KTP, NIK dan persetujuan valid: HTTP 201, JSON `user` dan `token`.
3. `GET /api/me` dengan token tersebut: HTTP 200, akun yang sama.
4. Login email/password akun tersebut: berhasil. Super Admin memakai login web,
   bukan endpoint login mobile.

Pembaruan ini tidak menyatukan atau menyalin isi database antar laptop. Gunakan
backend bersama agar registrasi dari APK bisa terlihat pada web yang sama.
