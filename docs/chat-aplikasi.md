# Chat aplikasi dan notifikasi

Halaman **Pesan** (`/admin/pesan`) adalah satu kotak masuk untuk chat akun Penerima/Donatur dan riwayat percakapan terkait pengajuan. Semua tampil dalam satu daftar, bisa dicari dan dibalas dari halaman yang sama. Label Penerima, Donatur, dan nomor pengajuan memberi konteks tujuan balasan. Tidak ada lagi menu Pesan Aplikasi terpisah. Alamat lama `/admin/pesan-aplikasi` mengarah ke Pesan dan mempertahankan akun/ruang yang dipilih. Chat Donatur tidak membuat pengajuan bantuan palsu.

Jalankan migrasi tambahan pada database yang digunakan server:

```sh
php artisan migrate --path=database/migrations/2026_11_17_100000_create_support_messages_table.php --force
```

Migrasi hanya menambah tabel `support_messages`; tidak mengisi, menghapus, atau mereset data lama. Tabel ini dibutuhkan sebelum menggunakan menu/API baru. Web/API lokal tim menggunakan database `nasi_darurat_web_merge_20261102` melalui launcher tunnel; pastikan koneksi database benar sebelum menjalankan perintah.

API berikut menggunakan token Sanctum dan akun aktif:

| Endpoint | Fungsi |
| --- | --- |
| `GET/POST /api/support-chat/{channel}` | Chat akun sendiri; channel `recipient` atau `donor` |
| `POST /api/support-chat/{channel}/read` | Tandai ID pesan masuk milik sendiri sebagai dibaca |
| `GET /api/notifications?channel=recipient` | Balasan petugas dan jumlah belum dibaca; donor memakai `channel=donor` |
| `GET /api/support-inbox` | Daftar percakapan untuk Operator/Super Admin |
| `GET/POST /api/support-inbox/{owner}/{channel}` | Baca/balas akun tujuan, khusus petugas |
| `POST /api/support-inbox/{owner}/{channel}/read` | Petugas menandai pesan pengguna sebagai dibaca |

Kirim JSON `{"body":"Pesan","client_id":"UUID-opsional"}`. Identitas pengirim selalu ditentukan dari sesi, bukan parameter klien. `client_id` mencegah pesan ganda ketika respons hilang dan klien mengulang. ID yang sama dengan isi/kanal berbeda ditolak. Ruang Donatur baru bisa dikirimi pesan oleh akun Donatur yang disetujui.

Riwayat menampilkan 100 pesan terakhir berurutan; API menerima `before_id` untuk mengambil pesan yang lebih lama. Tanda baca hanya diperbarui untuk pesan masuk di akun/kanal yang dituju. Notifikasi bersumber dari balasan petugas, bukan balasan simulasi.

Chat dipolling setiap 5 detik, notifikasi aplikasi setiap 20 detik. Belum ada layanan FCM untuk notifikasi sistem saat aplikasi tertutup. Lampiran foto/lokasi masih tersedia di chat per pengajuan lama; chat akun baru mendukung teks.

Validasi: `tests/Feature/SupportChatTest.php` menguji alur aplikasi → balasan Livewire web → notifikasi → dibaca, isolasi akun/kanal, persetujuan Donatur, idempotensi, dan penolakan akun nonaktif.
