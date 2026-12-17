# Quin Salon

## Sistem Informasi Persewaan Pakaian dan Jasa Rias Berbasis Web

Proyek ini merupakan aplikasi web untuk mendukung proses **persewaan pakaian adat, pakaian karnaval, aksesoris, dan jasa rias** pada **Quin Salon**. Sistem ini dirancang untuk membantu pelanggan melihat katalog layanan, memilih item, melakukan pemesanan, serta memilih metode pembayaran. Di sisi admin, sistem ini membantu pengelolaan data item, kategori, bundling, order, booking, dan pembayaran secara lebih terstruktur.

---

## Fitur Utama

### Customer

- Melihat katalog pakaian adat, pakaian karnaval, aksesoris, dan layanan
- Melihat detail item
- Menambahkan item ke keranjang
- Memilih tanggal, jam, lokasi, dan jumlah orang untuk jasa rias
- Checkout pesanan
- Memilih metode pembayaran
- Melakukan pemesanan dengan lebih praktis

### Admin

- Mengelola kategori
- Mengelola item dan gambar item
- Mengatur dasar harga, durasi, dan kapasitas slot jasa rias
- Mengelola paket bundling
- Mengelola data order
- Mengelola booking
- Verifikasi pembayaran
- Mengelola laporan

---

## Tujuan Sistem

Sistem ini dibangun untuk:

- mempermudah pelanggan dalam memperoleh informasi layanan tanpa harus datang langsung,
- membantu pemilik usaha mengelola data persewaan dan jasa rias,
- mendukung proses pemesanan yang lebih rapi dan terdokumentasi,
- serta memberikan pengalaman layanan yang lebih modern dan efisien.

---

## Teknologi yang Digunakan

- **Laravel** sebagai framework backend
- **MySQL** sebagai basis data
- **Vite** untuk asset bundling
- **Bootstrap / Tailwind CSS** untuk tampilan antarmuka
- **JavaScript** untuk interaksi frontend
- **Midtrans** untuk integrasi pembayaran digital

---

## Perbedaan Barang Sewaan dan Jasa Rias

- Pakaian dan aksesoris memakai tanggal mulai serta tanggal selesai sewa. Harga dihitung dari harga varian × jumlah item × jumlah hari.
- Jasa rias memakai appointment: tanggal, jam mulai, jumlah orang, lokasi layanan, dan catatan. Jasa tidak meminta tanggal selesai sewa.
- Admin dapat menentukan harga jasa rias per orang atau per sesi, durasi layanan, serta kapasitas orang per slot.
- Checkout memeriksa ulang benturan waktu dan kapasitas. Order menyimpan snapshot harga pada `order_items` dan jadwal pada `service_appointments`.
- Pembayaran berhasil mengonfirmasi appointment. Pembayaran gagal, kedaluwarsa, atau direfund membatalkan appointment dan melepas slot.

---

## Struktur Modul Utama

Beberapa modul utama yang terdapat pada sistem ini antara lain:

- Dashboard
- Katalog Item
- Detail Item
- Keranjang
- Checkout
- Pembayaran
- Manajemen Kategori
- Manajemen Item
- Manajemen Order
- Manajemen Booking
- Laporan

---
