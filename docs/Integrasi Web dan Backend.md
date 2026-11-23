# Integrasi Web dan Backend — 27 Oktober 2026

## Sumber

- Web: main `bdab3db2e45a947710435dfbb79e340143658e41`, termasuk padding/seeder dan tampilan login terbaru teman.
- Backend: main `6832759bc65b91ec9d0da863e76e22df5b852ad0`.

Dua repo memiliki riwayat Git terpisah. Integrasi dilakukan secara selektif di atas riwayat Web agar file dan fitur teman dipertahankan. Tidak mengganti seluruh folder dengan project Backend.

## Hasil gabungan

Controller akun/Donatur dan tes autentikasi mengikuti Backend terbaru: NIK wajib 16 digit, KTP privat, terms_accepted serta donor_terms_accepted wajib accepted, ringkasan status Donatur dan identity_uploaded tersedia. Kontrak lengkap ada di Kontrak API Akun.md.

Model User tetap versi Web dengan FilamentUser/HasName, canAccessPanel, relasi profil/KTP, Sanctum dan isDonor. Semua halaman, view, tema, asset, provider Filament, seeder dan migration Web dipertahankan. Dependensi composer.json/composer.lock tidak diubah.

View welcome dari Backend ditambahkan untuk memenuhi route / milik Web yang sebelumnya merujuk view yang tidak tersedia. View welcome_bak Web tetap ada.

Tes fondasi tetap menguji 20 tabel/202 kolom/37 FK desain awal, dengan perhitungan FK dibatasi pada tabel tersebut agar tabel tambahan admin_case_actions tidak dianggap pengurangan/kerusakan skema. Koneksi pengujian memakai lingkungan testing lokal.

## Memasang ke project yang sudah dipakai

1. Simpan perubahan kode teman yang belum dipush; backup database dan folder storage privat terlebih dahulu.
2. Gabungkan commit integrasi melalui Git. Jangan menyalin folder secara menimpa keseluruhan project.
3. Pertahankan .env, APP_KEY, koneksi database dan storage lama. Jangan menyalin .env uji dari laptop ini.
4. Jalankan composer install bila dependensi lokal belum tersedia; lockfile Web dipertahankan. Aktifkan extension PHP yang dibutuhkan Filament, termasuk intl serta driver PostgreSQL.
5. Periksa php artisan migrate:status. Integrasi API akun ini TIDAK menambah atau mengubah migration. Database Web yang sudah terpasang tidak perlu direset atau diseed ulang.
6. Jika ada migration Web lama yang belum pernah dijalankan di lingkungan tujuan, periksa datanya sebelum menjalankan migration pending. UNIQUE index laporan bisa ditolak jika data lama duplikat.
7. Untuk menyediakan aset lokal Livewire: php artisan livewire:publish --assets. Hal ini diperlukan pada lingkungan lokal ini agar skrip login dapat dilayani sebagai file publik.
8. Jalankan Web lalu uji login Super Admin. APK memakai alamat /api dari server gabungan yang disepakati dan bisa dijangkau HP.

Tidak menggunakan migrate:fresh, migrate:refresh, DROP, TRUNCATE atau seeder pembersih untuk upgrade ini. Seeder demo tetap merupakan kode teman; jangan menjalankannya ulang pada data yang sedang dipakai tanpa meninjau cleanup-nya.

## Pengujian

21 tes PHPUnit lulus, 154 assertions, pada PostgreSQL uji terpisah. Hasil ini mencakup validasi register/KTP/persetujuan, token, blokir akun, persetujuan Donatur oleh Super Admin, akses panel Super Admin, render dashboard/manajemen, akun API terlihat di Web dan pelestarian akun/berkas identitas uji lama. Tes menggunakan transaksi rollback dan storage palsu; tes tersebut mendahului perubahan role terbaru.

Login Super Admin juga diperiksa melalui browser pada salinan integrasi lokal. Statistik nol karena database uji baru. Database teman dan server produksi belum diuji atau diubah.

## Batas cakupan

Integrasi ini menyatukan API akun dengan Web yang ada, bukan menyelesaikan seluruh API bantuan/donasi/chat APK. Perilaku lain yang sudah ada pada Web dipertahankan.

Ketidakcocokan lama antara ReviewUserReport yang menulis case_type user_report dan CHECK admin_case_actions yang belum mengizinkannya masih perlu perbaikan terpisah. Integrasi ini tidak mengedit migration yang sudah pernah dipakai atau menghapus data untuk menyelesaikannya.

Form CRUD generik Donatur/User masih perlu pemeriksaan lanjutan sesuai role dan aturan model. Review admin hanya dilakukan oleh Super Admin melalui web; API APK tidak menyediakan endpoint review. Jangan membuka mass assignment global untuk memperbaiki form.

Repo Backend tetap menjadi sumber versi API akun yang diambil. Pengembangan berikutnya perlu menentukan sumber runtime dan sinkronisasi kode bersama agar dua salinan API tidak berkembang berbeda.
