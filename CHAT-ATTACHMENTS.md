# Kamera dan lampiran chat

Chat Penerima dan Donatur menyediakan tombol Kamera, Pilih foto, dan Lampirkan file.
Pilih lampiran, periksa pratinjau/nama, tambahkan keterangan bila perlu, lalu Kirim.
Lampiran dapat dikirim tanpa teks. Jika gagal, teks dan lampiran tetap ada untuk dicoba lagi.
Ketuk foto atau nama file dalam bubble untuk membukanya.

Format: JPG/JPEG, PNG, WEBP, PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, TXT/CSV, ZIP.
Maksimal 10 MB per pesan, satu lampiran. Server memvalidasi isi file.
Kamera/galeri memakai image_picker; dokumen memakai file_selector yang sudah ada.

## Pemasangan server dan APK

Server web yang dipakai API APK harus memasang perubahan web dan migrasi
`2026_12_03_000001_add_attachments_to_support_messages.php` terlebih dahulu:

```powershell
php artisan migrate --path=database/migrations/2026_12_03_000001_add_attachments_to_support_messages.php
php artisan optimize:clear
```

Migrasi ini menambah lokasi file dan metadata pada support_messages; tidak mengganti role akun.
File disimpan pada disk local privat, bukan pada Firebase atau folder public.
API mengeluarkan tautan bertanda tangan yang berlaku 10 menit untuk pratinjau/unduh.
Tautan itu dapat dibuka siapa pun yang memilikinya selama masih berlaku; jangan membagikannya.
Riwayat chat tetap dilindungi autentikasi serta pemisahan kanal dan akun.
Perbarui percakapan bila tautan kedaluwarsa.

Web admin: buka Pesan, pilih percakapan akun, gunakan Kamera/Galeri/Lampirkan file.
Akses kamera browser memerlukan HTTPS atau localhost serta izin pengguna.
Lampiran menggunakan mekanisme FirebaseRelay chat yang sudah ada untuk push, bukan layanan push baru.

Setelah server siap, build dan pasang APK baru:

```powershell
dart tool/run_connected.dart --build-apk
```

Pada web, pastikan batas upload PHP/web server mengizinkan 10 MB ditambah overhead multipart.
Jangan menyimpan kredensial di APK. Tidak perlu menjalankan PostgreSQL migration reset.

## Uji di perangkat

1. Penerima mengirim foto kamera ke admin; pastikan foto tampil di web.
2. Admin membalas dengan PDF dan foto; pastikan tampil/dapat dibuka di APK.
3. Ulangi untuk akun Donatur yang telah disetujui.
4. Batalkan pemilihan file; pastikan tidak ada pesan terkirim.
5. Coba file di atas 10 MB dan format yang tidak didukung; harus ditolak.
6. Letakkan APK di latar belakang, kirim lampiran dari admin, cek push.

Tes otomatis memeriksa kontrak multipart, validasi, idempotensi, riwayat, tautan privat,
antarmuka composer, bubble dokumen, dan event notifikasi. Pengujian fisik kamera/push
tetap memerlukan server terbaru dan HP; tes otomatis tidak membuktikan deploy ngrok.

## File yang ditambah/diubah

Flutter:
- `lib/models/chat_attachment.dart` (baru), `lib/models/chat_message.dart`
- `lib/widgets/chat_composer.dart` dan `lib/widgets/chat_attachment_view.dart` (baru)
- `lib/widgets/chat_bubble.dart`
- `lib/pages/chat_admin_page.dart`, `lib/pages/chat_tracking_pages.dart`
- `lib/repositories/chat_repository.dart`, `lib/repositories/api_chat_repository.dart`
- `lib/service/support_service.dart`
- `test/chat_attachment_test.dart` (baru), `test/local_chat_repository_test.dart`
- `CHAT-ATTACHMENTS.md` (baru)

Web:
- `app/Support/ChatAttachment.php` (baru), `app/Support/SupportInbox.php`
- `app/Models/SupportMessage.php`
- `app/Http/Controllers/Web/ChatAttachmentController.php` (baru)
- `app/Http/Controllers/Api/SupportChatController.php`
- `app/Filament/Pages/ManageMessages.php`
- `resources/views/admin-messages.blade.php`, `routes/web.php`
- `database/migrations/2026_12_03_000001_add_attachments_to_support_messages.php` (baru)
- `tests/Feature/ChatAttachmentTest.php` (baru)
- `CHAT-ATTACHMENTS.md` (baru)

Hasil verifikasi: 14 tes Flutter lulus; 6 tes web/42 assertions lulus;
analisis file Flutter yang terkait bersih; template Blade berhasil dikompilasi.
