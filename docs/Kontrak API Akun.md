# Kontrak API akun dan Donatur

Versi kode 27 Oktober 2026. Semua path di bawah memakai prefix `/api` dan header `Accept: application/json`.

## Register

`POST /register` memakai multipart/form-data:

| Field | Aturan |
|---|---|
| full_name | Wajib, teks maksimal 150 karakter |
| phone | Wajib, teks maksimal 30 karakter; APK memeriksa format WhatsApp |
| email | Wajib, format email, maksimal 255 karakter, unik |
| password | Wajib minimal 8 karakter |
| password_confirmation | Wajib sama dengan password |
| ktp | Wajib file JPEG/PNG/WebP maksimal 5 MiB |
| nik | Wajib 16 angka |
| terms_accepted | Wajib diterima; multipart gunakan `1` |
| device_name | Opsional, maksimal 100 karakter |

`role`, `staff_role` dan `account_status` tidak boleh dipilih melalui register publik. KTP disimpan di disk privat. Validasi format NIK tidak membuktikan keaslian identitas.

Respons 201 berisi `user` dan `token`. Data user memuat `id`, `email`, `profile`, `staff_role`, `donor_enabled`, `identity_uploaded`, serta `donor_application`. Password, NIK, dan path KTP tidak dikembalikan. Kesalahan input menghasilkan 422 dengan `errors` per field.

## Login, akun sendiri dan logout

- `POST /login`: JSON email, password, dan device_name opsional. Respons berisi user dan token.
- `GET /me`: respons data akun sendiri.
- `POST /logout`: mencabut token sesi perangkat.

Endpoint terlindungi menggunakan `Authorization: Bearer <token>`. Akun diblokir ditolak; login Super Admin melalui API mobile juga ditolak.

`donor_application` bernilai null atau ringkasan pengajuan terakhir dengan id, status, submitted_at, reviewed_at, review_note. `identity_uploaded` hanya boolean keberadaan dokumen. `donor_enabled` berasal dari hasil persetujuan di server.

## Pengajuan Donatur

`POST /donor-applications` memakai token akun yang sama dan JSON:

```json
{"donor_terms_accepted": true}
```

Respons 201 berisi pengajuan dengan status `pending`. Tidak langsung memberi akses Donatur. Pengajuan pending/approved yang sudah ada menghasilkan 409; klien memuat ulang status melalui `/me`.

`POST /operator/donor-applications/{id}/review` hanya untuk Operator, dengan decision `approved` atau `rejected`. `review_note` wajib pada penolakan. Operator tidak dapat memeriksa pengajuannya sendiri.

## Integrasi

Backend terbaru ini sudah memuat penyesuaian dalam patch pendamping repo APK. Tidak perlu menerapkan patch yang sama lagi. Klien lama perlu menambahkan NIK dan field persetujuan; tanpa field tersebut API mengembalikan 422.

Syarat ditampilkan oleh APK dan persetujuan diperiksa API. Belum ada penyimpanan riwayat versi kebijakan. OCR dan pemeriksaan KTP ke layanan identitas belum diimplementasikan.

Bukti pengujian: 7 tes API Laravel/PostgreSQL lulus, 59 assertions, menggunakan transaksi rollback dan file uji. HP Android fisik serta koneksi server tim belum diuji.
