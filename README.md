# GUDANGKU — prototipe staging PSI Sesi 13

## Instalasi (XAMPP, Windows)

1. Ekstrak folder **gudangku** ke `C:\xampp\htdocs\gudangku`.
2. Jalankan Apache dan MySQL di XAMPP Control Panel.
3. Buka http://localhost/phpmyadmin/, pilih Import, pilih database.sql, lalu Go/Import. SQL membuat database `gudangku_staging` beserta lima tabel dan data demo.
4. Buka http://localhost/gudangku/ (jika Apache memakai port 8080, gunakan http://localhost:8080/gudangku/).
5. Login: `petugas`; password: `gudangku123`. Ubah pengaturan di config.php bila MySQL memakai port atau password lain.
6. Coba master bahan baku, filter stok menipis, pengeluaran barang, dan detail riwayat.
7. Klik **Uji staging** dan **Jalankan 13 test case**, baca konfirmasi reset data demo. Unduh CSV dan screenshot hasil, termasuk rincian masing-masing test. Kirim hasil kepada anggota QA untuk memasukkannya ke laporan.

## GitHub dan perbaikan

Setelah ekstraksi, buka terminal di dalam folder gudangku dan jalankan:
```
git init
git add .
git commit -m "Prototipe awal GUDANGKU"
```
Buat repository kosong di GitHub (nama gudangku), lalu ikuti perintah push yang diberikan GitHub. Jangan mengunggah konfigurasi kredensial produksi. Jika pengujian menemukan bug, lakukan perbaikan, jalankan ulang skenario, catat hasil aktual, commit dengan pesan spesifik, dan push. Salin URL commit/PR yang benar-benar tersedia. Jangan mengarang link atau hasil pengujian.

## Batasan

Ini prototipe lokal dengan login demo, bukan aplikasi produksi. Jalankan hanya pada XAMPP/staging; tidak memiliki otentikasi pengguna berbasis database, peran beragam, atau keamanan produksi. Fitur master mencakup tambah/edit dan daftar/filter; penghapusan belum tersedia. Kolom sisa_stok pada detail merupakan tambahan untuk menyimpan saldo saat transaksi. API mendukung `api/v1/index.php?route=bahan-baku` dan URL rapi `api/v1/bahan-baku` jika mod_rewrite aktif.

Runner menerapkan 13 uji teknis berbasis respons API dan stok melalui browser, bukan tanda tangan penerimaan pengguna. Setelah seluruh uji, lakukan pengujian UI manual, verifikasi hasil bersama pengguna, lalu isi keputusan UAT. Jangan anggap PASS jika belum dieksekusi.
