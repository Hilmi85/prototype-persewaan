# Baseline UI/UX Customer

Snapshot ini menyimpan kondisi UI/UX customer yang aktif pada:

- Tanggal: 30 Juli 2026
- Waktu: 20.40 WIB
- Arsip: `customer-ui-baseline-2026-07-30_20-40-WIB.zip`
- Ukuran arsip: 3.190.780 byte
- Entri arsip: 229
- File yang diverifikasi: 196
- Hasil verifikasi checksum file: 196 cocok, 0 berbeda
- SHA-256 arsip:

  ```text
  08F81648936E692C4DF5C3078E331C752AEC05FB2FD7F26694E2E9DF84623EA9
  ```

## Cakupan Snapshot

Snapshot menyimpan struktur path asli untuk:

- seluruh halaman dan layout `resources/views/customer`;
- halaman autentikasi dan profil yang dilihat customer;
- layout serta komponen Blade bersama;
- CSS, JavaScript, library, dan SCSS customer;
- gambar item yang membentuk tampilan katalog saat snapshot dibuat;
- sumber CSS/JavaScript Vite dan hasil build saat ini;
- konfigurasi Tailwind, PostCSS, dan Vite;
- `package.json` dan `package-lock.json`;
- helper label/jenis item yang digunakan tampilan customer.

Path lengkap yang disimpan:

```text
resources/views/customer
resources/views/auth
resources/views/profile
resources/views/layouts
resources/views/components
public/assets/customer
public/img_item_upload
public/build
resources/css
resources/js
app/Support/ItemOptions.php
tailwind.config.js
postcss.config.js
vite.config.js
package.json
package-lock.json
```

Snapshot tidak menyimpan `.env`, credential, database, `vendor`,
`node_modules`, cache, log, atau source backend transaksi.

## Prosedur Pemulihan

Jika desain baru tidak cocok, minta pemulihan menggunakan nama baseline:

```text
customer-ui-baseline-2026-07-30_20-40-WIB
```

Proses pemulihan yang aman:

1. Buat snapshot baru dari kondisi yang akan diganti.
2. Verifikasi SHA-256 arsip baseline.
3. Ekstrak baseline ke direktori sementara.
4. Timpa hanya path yang tercantum dalam cakupan snapshot.
5. Bersihkan cache Blade.
6. Jalankan build frontend.
7. Jalankan automated test dan periksa halaman customer.

Pemulihan baseline tidak boleh mengubah database, `.env`, credential
Midtrans, source checkout backend, atau data admin.
