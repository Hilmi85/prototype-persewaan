# Laporan Black-Box Testing Berdasarkan Proposal

## Dasar Pengujian

- Dokumen: `Seminar Proposal - 222355201014.pdf`
- Bagian: 3.3.4.6 Pengujian Website Menggunakan Black Box Testing
- Halaman proposal: 37–39
- Tanggal pengujian: 30 Juli 2026
- Pengujian ulang terakhir: 30 Juli 2026 pukul 20.33 WIB
- Framework: Laravel 12.0.1
- PHP: 8.3.21
- Suite pengujian: `tests/Feature/ProposalBlackBoxTest.php`
- Database aplikasi/runtime: MySQL (`DB_CONNECTION=mysql`).
- Database automated test: SQLite in-memory yang dipaksa oleh konfigurasi
  `phpunit.xml` khusus proses pengujian.
- Pemisahan database tersebut memastikan data MySQL operasional/development
  tidak diubah oleh automated test.
- Batas integrasi QRIS menggunakan mock gateway sandbox. Pengujian tidak
  memakai credential atau jaringan Midtrans produksi.

## Ringkasan

| Status | Jumlah |
|---|---:|
| Valid | 13 |
| Tidak valid | 0 |
| Total | 13 |
| Tingkat kelulusan | 100% |

Pada pengujian awal, BB-05, BB-06, dan BB-07 terblokir oleh HTTP 500.
Defect tersebut sudah diperbaiki, lalu ketiga skenario diuji ulang dan
seluruhnya dinyatakan valid.

## Hasil Pengujian

| ID | Fitur | Input/Tindakan Utama | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| BB-01 | Dashboard dan katalog | Membuka halaman beranda, katalog, dan dashboard admin | Item, bundle, harga, dan dashboard tampil | Seluruh halaman merespons HTTP 200 dan data aktif tampil | Valid |
| BB-02 | Form rekomendasi paket | Pernikahan, Jawa, Tidak Ditentukan, butuh rias, budget Rendah | Paket Pengantin Jawa Lengkap | API mengembalikan rule `WEDDING_JAVA_MAKEUP`, ID paket database, nama paket yang benar, dan menyimpan riwayat | Valid |
| BB-03 | Konfirmasi ketersediaan | Memeriksa varian KJP-S sebelum dan setelah terdapat booking bentrok | Stok tersedia sebelum booking dan berkurang setelah booking | API memperhitungkan stok dasar, reserved stock, available stock, dan menolak jumlah yang melebihi sisa | Valid |
| BB-04 | Form data customer | Mengirim nama, username, telepon, email, alamat, dan password valid | Data customer tersimpan | Customer tersimpan dengan role customer dan pengguna berhasil diautentikasi | Valid |
| BB-05 | Pemesanan item atau bundle | Membuka checkout Paket Pengantin Jawa Lengkap dan melanjutkan pemesanan | Order, bundle, item, varian, dan snapshot harga tersimpan | Checkout terbuka; order, relasi bundle, item, varian, dan snapshot harga resmi tersimpan | Valid |
| BB-06 | Booking penyewaan | Mengisi jadwal acara dan periode sewa melalui checkout bundle | Booking dan seluruh tanggal tersimpan | Booking, jenis acara, tanggal acara, tanggal rias, serta periode sewa tersimpan sesuai input | Valid |
| BB-07 | Metode pembayaran | Membuka checkout, memilih Tunai atau QRIS Midtrans | Kedua metode tampil dan payment dibuat sesuai pilihan | Tunai dan QRIS tampil; payment tunai dan transaksi QRIS sandbox terbentuk dengan nominal order | Valid |
| BB-08 | Login admin | Login dengan password salah lalu password benar | Login salah ditolak; login benar menuju dashboard | Kredensial salah ditolak dan kredensial benar diarahkan ke dashboard admin | Valid |
| BB-09 | Kelola data master | Menambah kategori karnaval, item, varian, bundle, dan rule | Seluruh perubahan tersimpan dan saling terhubung | Kategori, item, stok varian, relasi bundle, dan rule aktif tersimpan | Valid |
| BB-10 | Cek order dan booking | Membuka daftar admin dengan kode order dan booking tertentu | Data transaksi masuk tampil | Kode order, booking, dan customer tampil pada tabel admin | Valid |
| BB-11 | Verifikasi pembayaran | Admin mengubah pembayaran tunai pending menjadi paid dan mengirim nominal palsu | Payment paid; nominal memakai order; order dan booking sinkron | Payment menjadi paid, nominal palsu diabaikan, order confirmed, booking scheduled | Valid |
| BB-12 | Perbarui status order | Mengubah status menjadi in_progress lalu completed | Perubahan order tersimpan dan booking ikut berubah | Order berubah sesuai input; booking menjadi picked_up lalu done | Valid |
| BB-13 | Kelola laporan | Memfilter transaksi completed/tunai pada rentang tanggal dan mengekspor PDF | Data transaksi tampil dan PDF tersedia | Ringkasan sesuai database, kode order tampil, dan PDF berhasil diunduh | Valid |

## Defect yang Ditemukan dan Diselesaikan

### DEFECT-BB-01 — Checkout Bundle HTTP 500

- Severity: High
- Status: Selesai diperbaiki dan lulus regression test
- Dampak:
  - customer tidak dapat membuka form checkout bundle;
  - pemesanan bundle dari antarmuka customer terhenti;
  - pembuatan booking melalui checkout terhenti;
  - pemilihan pembayaran Tunai/QRIS dari checkout terhenti.
- Langkah reproduksi:
  1. Buka paket aktif yang mempunyai isi.
  2. Klik tombol checkout paket.
  3. Akses route `checkout.bundle.show`.
- Hasil aktual: HTTP 500.
- Pesan error:

  ```text
  Undefined variable $itemType
  ```

- Lokasi teridentifikasi:

  ```text
  resources/views/customer/checkout-bundle.blade.php:191
  ```

- Penyebab: `$itemTypeLabel` menggunakan `$itemType`, tetapi variabel tersebut
  tidak pernah diinisialisasi di dalam callback pemetaan item bundle.
- Perbaikan:
  - label tipe item sekarang diambil melalui sumber terpusat
    `ItemOptions::label()`;
  - pola error yang sama pada halaman detail bundle juga diperbaiki;
  - BB-05, BB-06, dan BB-07 diuji ulang.

## Perintah Pengujian

```bash
php artisan test tests/Feature/ProposalBlackBoxTest.php
```

Hasil saat laporan dibuat:

```text
Black-box proposal: 13 passed (118 assertions)
Seluruh automated test: 64 passed (475 assertions)
npm run build: berhasil
Blade view cache: berhasil
```

Tidak ada skenario proposal yang gagal setelah `DEFECT-BB-01` diperbaiki.

## Pengujian yang Masih Memerlukan Lingkungan Eksternal

Pengujian QRIS production belum dilakukan karena membutuhkan:

- `MIDTRANS_SERVER_KEY`;
- `MIDTRANS_CLIENT_KEY`;
- merchant sandbox/production yang aktif;
- URL webhook yang dapat diakses oleh server Midtrans.

Pengujian QRIS production tetap perlu dilakukan pada lingkungan terkontrol
setelah credential dan URL webhook tersedia.
