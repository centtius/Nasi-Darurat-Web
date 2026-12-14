# Rincian penggunaan dana

Laporan Donatur membaca snapshot yang diterbitkan admin lewat `GET /api/published-reports`.
Perubahan web yang belum diterbitkan tidak mengubah laporan lama di aplikasi.

## Cara admin mengisi

1. Buka Laporan dan pilih periode.
2. Pada form langsung di halaman, aktifkan **Isi / perbarui rincian penyaluran**
   untuk penyaluran yang sudah dicairkan pada periode laporan.
   Masukkan kategori bantuan/kurir/transfer, uraian, jumlah, satuan, dan harga satuan.
   Jumlah setiap kategori wajib sama dengan biaya pada penyaluran tersebut; rincian
   menjelaskan biaya yang sudah tercatat, bukan menambah pengeluaran kedua kali.
3. Aktifkan **Catat belanja Jumat Berkah** untuk belanja yang benar-benar dibayar.
   Isi tanggal WIB, rincian, dan nota jika ada. Catatan yang keliru dapat dibatalkan
   dengan memilih **Batalkan catatan belanja yang keliru (opsional)**, lalu isi penggantinya.
   Pembatalan tetap diaudit.
4. Tekan **Kirim ke Donatur** untuk memvalidasi, menyimpan seluruh isian, dan
   menerbitkan laporan dalam satu transaksi. Jika gagal, biaya tidak tersimpan sebagian.
   Form dikosongkan setelah berhasil agar pengeluaran tidak tercatat lagi saat mengirim ulang.
   **Ekspor Data** hanya mengunduh catatan tersimpan; isian yang belum dikirim tidak disimpan.
5. Di aplikasi, buka Laporan Donasi dan **Muat ulang laporan**.

Nota dan uraian akan dibaca Donatur. Tutupi informasi pribadi pada nota sebelum unggah.
Bukti disimpan privat; API menghasilkan tautan bertanda tangan yang berlaku 10 menit.
Jika tautan kedaluwarsa, muat ulang laporan. Laporan terbitan dan nota aslinya tetap
tersimpan saat rincian penyaluran diganti atau catatan operasional dibatalkan.

## Perhitungan

- Dana masuk: donasi uang terverifikasi pada periode terpilih.
- Dana tersalurkan: bantuan + kurir + biaya transfer yang sudah dicairkan.
- Sebanyak 5% donasi terverifikasi dicadangkan untuk Jumat Berkah. Hanya belanja yang sudah dibayar dihitung sebagai pengeluaran. Biaya operasional lama tetap dicatat terpisah.
- Total Pengeluaran pada kartu ringkasan mencakup dana yang sudah dibayar dan cadangan Sembako. Tabel memisahkan keduanya untuk setiap jenis bantuan.
- Total sudah dibayar mencakup dana tersalurkan, belanja Jumat Berkah dan biaya operasional lama. Grafik bulanan mengikuti tanggal pembayaran.
- Sisa dana periode dihitung dari dana masuk dikurangi total yang sudah dibayar.
- Sisa dana bantuan mengurangi sisa dana periode dengan sisa alokasi Jumat Berkah dan cadangan Sembako.
- Cadangan Sembako mengikuti persetujuan dalam periode yang masih aktif dan belum cair, termasuk ongkir tercatat. Pembatalan melepaskan cadangan. Setelah bukti penyaluran dicatat, pengeluaran mengikuti tanggal pencairan.

Sisa dana periode bukan saldo rekening; saldo awal, refund, dan transaksi yang belum
dicatat tidak termasuk. Jumlah porsi/harga satuan data lama tidak diisi otomatis.
Laporan lama tetap terbaca dan diberi keterangan potongan operasional lama.

## Memasang di server web

Setelah perubahan sumber web tersedia di server:

```powershell
php artisan migrate --path=database/migrations/2026_12_07_000001_create_report_cost_items.php --force
php artisan optimize:clear
```

Sediakan izin tulis storage, unggahan JPG/PNG/WebP/PDF maksimal 10 MB, dan batas
`post_max_size` yang lebih besar. Pasang APK baru untuk melihat rincian di HP.
Menyalakan ngrok saja tidak menyalin kode, migrasi, atau APK baru.
