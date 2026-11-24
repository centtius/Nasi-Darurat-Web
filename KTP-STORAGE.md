# Penyimpanan KTP privat

APK tetap mengirim multipart `ktp` ke Laravel. PostgreSQL menyimpan NIK, `ktp_path`, `ktp_disk` dan waktu unggah; foto ada di penyimpanan privat. Browser/APK tidak menerima API secret atau URL Cloudinary. Foto hanya disajikan oleh route Web yang memeriksa login, status akun dan peran Super Admin, dengan header no-store dan audit akses.

## Konfigurasi server

Jalankan `php artisan migrate`. Pilihan bawaan untuk unggahan baru tetap `KTP_STORAGE_DISK=local`. Untuk server bersama yang sudah dikonfigurasi, pilih `cloudinary` dan atur `CLOUDINARY_CREDENTIALS` ke file JSON privat **di luar repo dan direktori public**, berisi `cloud_name`, `api_key`, `api_secret`. Jangan kirim file tersebut ke Gitea, APK, atau anggota tim yang hanya menggunakan aplikasi. Alternatifnya gunakan environment server `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET`. Sesudah mengganti konfigurasi jalankan `php artisan config:clear` dan mulai ulang proses server jangka panjang.

Unggahan Cloudinary selalu memakai delivery type **authenticated**, ID acak, overwrite=false, permintaan bertanda tangan SHA-256 dan TLS terverifikasi. Tidak memakai unsigned upload preset atau URL publik. `CLOUDINARY_CA_FILE` dapat menunjuk bundle CA tepercaya; jangan mematikan verifikasi TLS. Koneksi gagal menghasilkan 503, tanpa diam-diam menyimpan di lokal ketika cloud dipilih.

Setiap dokumen memiliki disk sendiri; mengganti konfigurasi tidak memutus KTP lokal yang lama. Admin dapat memilih **Lihat KTP** di Dokumen Identitas. Lokasi dan pemilik file tidak dapat diedit manual melalui form admin.

## Menyalin dokumen lama

`php artisan identity:cloud-migrate` hanya menghitung dokumen lokal, tanpa mengunggah. Setelah backup, pemeriksaan akun tujuan dan persetujuan pemilik/pengelola data untuk transfer KTP ke Cloudinary, jalankan `php artisan identity:cloud-migrate --apply --confirm-private-upload`.

Per dokumen: unggah privat, unduh melalui server, cocokkan SHA-256, lalu ubah metadata dalam transaksi setelah memeriksa dokumen tidak berubah. File lokal asli **dipertahankan**. Jika gagal, metadata dokumen itu tetap lokal. Perintah dapat dilanjutkan tanpa menyalin ulang dokumen yang sudah beralih. Penghapusan salinan lokal memerlukan kebijakan retensi dan tindakan terpisah.

## Server tim

Teman yang memakai APK ke API bersama atau membuka Web bersama memakai dokumen yang sama. Pull kode tidak memindahkan file/database/kunci. Cloudinary menyimpan berkas; Laravel dan PostgreSQL masih berjalan di server tim. Selama server tersebut masih di laptop dan lewat ngrok, laptop dan tunnel tetap harus menyala.

## Pengujian

`IdentityCloudStorageTest` memakai gambar sintetis, HTTP fake dan transaksi database pengujian. Uji sambungan Cloudinary nyata juga harus memakai gambar sintetis terlebih dahulu; jangan menggunakan KTP asli sebagai fixture. Jalankan tes di database pengujian terpisah, bukan database tim.
