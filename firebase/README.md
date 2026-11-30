# Chat dan notifikasi Firebase

Project: `nasi-darurat-25479`. Login dan otorisasi tetap menggunakan Laravel/Sanctum. PostgreSQL menyimpan isi pesan. Firestore hanya menyimpan penanda pembaruan pada `signals/user_<id>`; pelanggan membaca ulang pesan melalui API yang memeriksa akun aktif dan pemilik percakapan. FCM mengirim pemberitahuan umum tanpa isi pesan pribadi.

## Status penyiapan 19 November 2026

Backend lokal sudah diaktifkan ke Firebase. Sertifikat publik pengganti dipasang dengan persetujuan pemilik, bagian privat disimpan di luar repositori, dan kunci lama dicabut. Pemeriksaan autentikasi server dan Firestore berhasil HTTP 200 sesudah pencabutan kunci lama. Sertifikat pengganti berakhir 19 November 2027; rotasikan sebelum tanggal tersebut.

Chat APK ke Web dan balasan Web ke APK telah diuji melalui tampilan aplikasi dengan akun sintetis pada database pengujian terpisah. Daftar notifikasi menerima balasan petugas, riwayat tetap tersedia, dan indikator Web serta APK menunjukkan sambungan Firestore aktif. Sebanyak 23 pemeriksaan API/Firebase langsung lulus, termasuk larangan membaca sinyal akun lain, akses tanpa login, dan penulisan sinyal oleh pelanggan. Akun dan sinyal Firebase pengujian serta database pengujian telah dibersihkan; data utama dipertahankan.

Cloud Messaging V1, VAPID, konfigurasi Android/Web, serta pendaftaran perangkat sudah disiapkan. Notifikasi sistem ketika Android berada di latar belakang **belum terverifikasi pada HP fisik**: belum ada perangkat ADB yang tersambung. Izin push browser juga belum selesai di browser pengujian. Jangan menyamakan keberhasilan notifikasi dalam aplikasi dengan keberhasilan push di luar aplikasi.

Build APK Android debug berhasil pada 19 November 2026 menggunakan Java 21, Android SDK 35, dan CMake 3.22.1. Integritas APK, tanda tangan, izin Internet/notifikasi, layanan Firebase Messaging, identitas project Firebase, dan alamat API ngrok yang dikompilasi sudah diperiksa. Kunci privat server tidak disertakan. Permintaan validasi FCM ke server Firebase berhasil HTTP 200 dengan `validate_only`, tanpa mengirim pesan ke perangkat; pengujian notifikasi Android di latar belakang tetap memerlukan perangkat.

## Aktivasi setelah pemilik mengizinkan kunci server

1. Simpan JSON service account secara privat di luar repositori dan folder `public`. Jangan masukkan kunci ke APK, Git, lampiran chat, atau log.
2. Isi `.env` privat: `FIREBASE_ENABLED=true`, `FIREBASE_PROJECT_ID=nasi-darurat-25479`, `FIREBASE_CREDENTIALS=<absolute-private-file>`, dan `FIREBASE_VAPID_KEY=<public-web-push-key>`. `FIREBASE_CA_FILE` dapat menunjuk berkas CA yang dipercaya sistem jika lingkungan memakai inspeksi HTTPS; validasi TLS tetap aktif.
3. Jalankan `php artisan migrate` dan `php artisan config:clear` pada database yang benar. Publikasikan `firebase/firestore.rules` ke project tersebut. Aturan hanya mengizinkan pengguna membaca dokumen sinyal UID miliknya; seluruh penulisan pelanggan dan pembacaan daftar ditolak.
4. Jalankan `php artisan schedule:work` bersama server. Launcher tunnel lokal juga sudah menyiapkan pekerja tunggal yang memanggil `firebase:deliver` tiap lima detik dengan konfigurasi database server yang sama. Pesan dan antrean tersimpan dalam transaksi yang sama. Pengiriman pertama terjadi setelah transaksi selesai; pengiriman ulang memakai jeda bertahap. Kegagalan Firebase tidak menghapus pesan.
5. Bangun ulang APK dengan `flutter pub get` lalu `flutter run --dart-define-from-file=api.shared.json`. Di halaman Notifikasi pilih **Aktifkan notifikasi perangkat** dan berikan izin pada perangkat. Web admin memiliki tombol **Aktifkan notifikasi**. HTTPS diperlukan untuk notifikasi Web, kecuali localhost.
6. Uji dua akun berbeda: APK ke Web, Web ke APK, baca/belum dibaca, pemuatan ulang riwayat, berganti akun, penolakan akses akun lain, dan notifikasi saat Android berada di latar belakang. Belum ada HP yang tersambung melalui ADB pada pemeriksaan lokal ini.

## Pemeriksaan yang telah selesai

Tes backend mencakup token Firebase sesuai akun yang login, tanda tangan RSA, perangkat tersimpan terenkripsi, pergantian pemilik perangkat, antrean idempoten dan rollback, pengiriman ulang, serta payload push tanpa isi pesan pribadi. Seluruh 59 tes backend (443 assertion) dan 114 tes Flutter lulus; satu tes integrasi eksternal Flutter tidak dijalankan tanpa fixture server. Build Web berhasil.

Firebase custom token berlaku singkat. ID token Firebase hanya memberi akses ke sinyal pembaruan; API Laravel tetap memeriksa sesi aktif untuk membaca pesan. Akun Firebase bukan akun login kedua dengan password terpisah.

Referensi: [custom tokens](https://firebase.google.com/docs/auth/admin/create-custom-tokens), [FCM HTTP v1](https://firebase.google.com/docs/cloud-messaging/send/v1-api), [FCM Flutter](https://firebase.google.com/docs/cloud-messaging/flutter/get-started).

## Perbaikan notifikasi Donatur dan chat (30 November 2026)

Persetujuan Donatur melalui `DonorApplicationReviewService` membuat event `donor-approved:<id>` dalam transaksi yang sama. Push memakai `type=donor_approved` dan hanya dikirim ke pemilik pengajuan. Penolakan dan transaksi yang dibatalkan tidak membuat push persetujuan. Event baru berlaku untuk persetujuan setelah pembaruan ini dipasang; jangan mengubah status akun lama hanya untuk mencoba notifikasi.

Chat admin tetap memakai antrean Firebase yang sama. Android memakai kanal `nasi_darurat_messages_v1` dengan suara bawaan dan prioritas tinggi. Saat aplikasi terbuka, APK menampilkan pesan FCM yang diterima melalui NotificationManager Android. Ini bukan pemicu sukses lokal. Isi percakapan tetap privat di API. Setelah login, Penerima maupun Donatur dapat mengizinkan notifikasi. Mengetuk push persetujuan memeriksa ulang `/api/me` sebelum membuka ruang Donatur.

Pasang perubahan server dengan `git pull --ff-only origin main`, `composer install --no-interaction --prefer-dist --no-scripts`, `php artisan config:clear`, dan `php artisan view:clear`. Pastikan Firebase aktif di konfigurasi privat server dan jalankan `php artisan schedule:work` agar antrean gagal dicoba lagi. Dependensi `firebase/php-jwt` harus terpasang: `composer install` diperlukan walaupun tidak ada perubahan lockfile. Tidak ada migration baru untuk perbaikan push ini.

Pasang APK hasil build baru, login sebagai Penerima, lalu izinkan notifikasi. Kirim chat admin ke akun tersebut saat APK terbuka, saat berada di latar belakang, dan setelah ditutup biasa. Uji persetujuan pengajuan Donatur yang masih pending. Ketuk masing-masing notifikasi dan pastikan halaman serta akun sesuai. Uji logout dan pergantian akun. Pengaturan kanal, mode Jangan Ganggu, dan izin notifikasi perangkat tetap menentukan suara/banner. Force stop aplikasi melalui pengaturan Android memerlukan aplikasi dibuka kembali.

Antrean tanpa perangkat terdaftar tetap menunggu retry (`firebase-device-unavailable`), sehingga persetujuan tidak dianggap terkirim ketika belum ada target. Uji unit menggunakan Firebase HTTP palsu dan SQLite di memori tidak membuktikan notifikasi sudah sampai ke HP fisik atau server ngrok sudah memakai source baru.