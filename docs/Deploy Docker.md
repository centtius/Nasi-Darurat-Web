# Deploy Nasi Darurat Web dengan Docker

Aplikasi ini memakai Laravel 12, PHP 8.3, Filament 3, dan PostgreSQL 16 di Docker.
Image memuat Nginx dan PHP-FPM. Konfigurasi mengikuti panduan dosen
"Laravel + Docker Compose for Dokploy: Student Guide" tanggal 26 Oktober 2026.

## Repo dan branch

- Repo: https://git.informatikapolines.id/Nasi-Darurat/Nasi-Darurat-Web
- Branch: `integrasi/backend-akun`
- Compose untuk server: `./docker-compose.yml`
- Domain yang diberikan: `https://pbl2601ika01.informatikapolines.id`
- Arahkan domain Dokploy ke service `app`, container port `80`.
- Deployment di server dilakukan dosen/admin Dokploy setelah menerima repo dan env privat.

Branch ini mencakup Web teman sampai commit `bdab3db` dan integrasi API akun
`c77f625`; jangan menggantinya dengan folder Flutter atau Backend lama.

## Uji lokal

Simpan konfigurasi Docker lokal dalam `.env` yang diabaikan Git. Gunakan
`APP_URL=http://localhost:8080`, `DB_HOST=db`, serta kredensial database khusus
Docker. Jangan menimpa konfigurasi lokal lain tanpa menyimpan salinannya.

```powershell
docker compose -f docker-compose.yml -f docker-compose.local.yml up --build
```

Buka `http://localhost:8080/admin/login`. Akun Super Admin mengikuti nilai
`SUPERADMIN_EMAIL` dan `SUPERADMIN_PASSWORD` dalam env Docker lokal.
Untuk berhenti tanpa menghapus data, gunakan Ctrl+C atau `docker compose stop`.
Data disimpan pada named volumes `db_data` dan `app_storage`; jangan hapus volume
untuk memperbarui kode.

## Serah terima ke dosen

1. Kirim URL repo, branch `integrasi/backend-akun`, nama/NIM, dan domain di atas.
2. Kirim isi `.env.dokploy.txt` melalui kanal privat; jangan commit file tersebut.
3. Dosen memasukkan env ke Dokploy, memilih Compose, mengaktifkan Isolated
   Deployments, mengatur domain `app:80` dan HTTPS, lalu melakukan Deploy.
4. `RUN_MIGRATIONS=true` menjalankan migration yang belum diterapkan.
5. `RUN_SEEDERS=DatabaseSeeder,SuperAdminSeeder` menyiapkan kebijakan awal dan
   akun Super Admin sesuai env. Ini tidak mengisi demo Donatur/penerima.
   Setelah penyiapan pertama, dosen dapat mengosongkan `RUN_SEEDERS` agar seeder
   akun tidak dijalankan lagi pada setiap restart.
6. Uji HTTPS, login, dan file upload setelah deployment. Keberhasilan localhost
   tidak membuktikan deployment server telah selesai.

## Penyimpanan dan perubahan

- `.env` dan `.env.*` selain contoh diabaikan Git dan konteks build Docker.
- Upload lokal di `storage/app` dan link `public/storage` dikecualikan dari image.
- Upload baru pada server disimpan di volume `app_storage`.
- Isi database dan upload milik anggota lain tidak ikut Git. Jika diperlukan,
  salin backup terpisah ke lingkungan baru; jangan menimpa database yang ada.
- Seeder demo lama memiliki cleanup. Jangan jalankan pada database berisi data
  yang ingin dipertahankan tanpa peninjauan.
- File sumber Web yang sudah ada tidak dihapus oleh penambahan Docker ini.

## Pemeriksaan pada 27 Oktober 2026

- Compose gabungan lokal lolos `docker compose ... config --quiet`.
- `bootstrap/app.php` lolos PHP lint; `git diff --check` lolos.
- Lockfile npm sesuai dependency utama di `package.json`.
- Halaman login Docker port 8080 terbuka dari browser; pengguna melaporkan login berhasil.
- Agent tidak dapat memeriksa ulang Docker daemon karena izin named pipe ditolak.
- Deployment server, HTTPS, dan routing domain belum terverifikasi.
