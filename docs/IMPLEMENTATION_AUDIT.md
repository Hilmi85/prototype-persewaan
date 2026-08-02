# Audit dan Implementasi Sistem Persewaan

Tanggal implementasi: 27 Juli 2026  
Zona waktu aplikasi: Asia/Jakarta

## 1. Hasil audit arsitektur

- Backend: Laravel 12, PHP 8.3, Eloquent ORM.
- Frontend: Blade, Bootstrap, Tailwind CSS, Alpine.js, Vite.
- Database utama: MySQL. Automated test menggunakan SQLite `:memory:`.
- Autentikasi: Laravel Breeze dengan `RoleMiddleware`; role utama `admin` dan `customer`.
- Payment: Midtrans Snap (QRIS melalui alur GoPay/QRIS desktop) dan pembayaran manual/tunai.
- Entitas utama: `users`, `roles`, `items`, `item_variants`, `bundles`,
  `bundle_items`, `recommendation_rules`, `orders`, `order_bundles`,
  `order_items`, `order_item_variants`, `rental_bookings`, dan `payments`.

Endpoint utama yang dipertahankan:

- `GET|POST /rekomendasi`
- `GET|POST /checkout/bundle/{bundle}`
- `GET|POST /checkout/keranjang`
- `POST /midtrans/notification`
- `GET /checkout/status/{orderCode}`
- `GET /checkout/receipt/{orderCode}` (signed URL)
- resource admin `bundles`, `recommendation-rules`, `orders`, dan `payments`

## 2. Masalah lama yang ditemukan

1. Pilihan enum berbeda antara form: `Photoshoot`/`Pemotretan`,
   `Sedang`/`Menengah`, dan `Unisex`/`Tidak Ditentukan`.
2. Mesin rule mengurutkan rule dari jumlah field terisi, belum mempunyai tier
   bisnis eksplisit. Rule budget dapat bersaing dengan rule spesifik.
3. Ketersediaan paket hanya membaca stok global dan belum selalu memakai
   rentang tanggal customer.
4. Form rekomendasi sempat mencampur lima kondisi rule dengan tanggal, jumlah,
   lokasi, dan catatan transaksi. Form kini hanya mengirim lima kondisi rule;
   data transaksi diminta pada checkout.
5. Checkout bundle memakai quantity 1 dan harga satu kali, sedangkan checkout
   keranjang sebelumnya belum memakai periode tarif secara konsisten.
6. Deposit, durasi paket, syarat paket, snapshot rekomendasi, dan idempotency
   checkout/payment belum tersedia.
7. Webhook Midtrans menerima callback tanpa signature, dapat mengambil nominal
   dari callback, belum idempoten, dan mencatat seluruh payload ke log.
8. Form admin dapat mengedit status/nominal payment QRIS secara manual.
9. Form registrasi mengirim `name`, sedangkan controller membutuhkan
   `fullname`, `username`, dan `phone`.
10. PHPUnit tidak dipisahkan dari MySQL pengembangan.

Komentar masalah logic lama juga diletakkan langsung pada
`RuleBasedRecommendationService::evaluateRecommendation()`.

## 3. Single source of truth dan normalisasi

Pilihan canonical berada di `config/rental.php` dan diakses melalui
`App\Support\RentalOptions`.

| Konsep | Nilai canonical |
|---|---|
| Jenis acara | Pernikahan, Wisuda, Lamaran, Pesta, Pemotretan, Lainnya |
| Adat | Jawa, Sunda, Minang, Batak, Bugis, Bali, Tidak Ada, Lainnya |
| Gender | Perempuan, Laki-laki, Tidak Ditentukan |
| Rias | boolean `true`/`false` |
| Budget | Rendah, Menengah, Tinggi, Custom |

Alias lama dinormalisasi, misalnya `Wedding` menjadi `Pernikahan`,
`Photoshoot` menjadi `Pemotretan`, `Sedang` menjadi `Menengah`, `Unisex`
menjadi `Tidak Ditentukan`, serta `Ya`/`Tidak` menjadi boolean. Normalisasi
menangani spasi dan perbedaan huruf besar-kecil.

Frontend tetap menggunakan `snake_case` sesuai konvensi form Laravel.
Respons JSON rekomendasi menggunakan camelCase. Database menggunakan
`snake_case`. Mapping dan validasi berada pada `RecommendationRequest` dan
`CheckoutRequest`.

Relevansi kondisi rule juga berada pada kontrak yang sama:

- `kategori_adat_relevant_for`: Pernikahan;
- `gender_relevant_for`: Wisuda;
- `butuh_rias_relevant_for`: Pernikahan dan Wisuda.

Form customer selalu menampilkan dan mewajibkan kelima input. Form paket
admin, form rule admin, normalisasi request, dan checkout memakai daftar enum
yang sama. Peta relevansi tidak menyembunyikan input customer; peta tersebut
memastikan rule hanya membaca kondisi yang dipakai oleh pseudocode.

Klasifikasi item juga dipusatkan pada `App\Support\ItemOptions`:

| Jenis inventori | Fungsi |
|---|---|
| `pakaian` | Item fisik yang memakai varian dan stok |
| `aksesoris` | Item fisik pelengkap yang memakai varian dan stok |
| `jasa_rias` | Layanan yang tidak membutuhkan varian fisik |

Kategori produk tetap berasal dari tabel `categories` dan dapat ditambah admin,
misalnya Pakaian Adat, Pakaian Karnaval Pria Anak-anak, atau koleksi baru.
Field Tema/Adat pada item menerima teks fleksibel. Alias lama `baju_adat`
dinormalisasi menjadi `pakaian`, sehingga form create/edit, varian, paket,
keranjang, checkout, rekomendasi, dan katalog memakai perilaku yang sama.

## 4. Rule engine

Seluruh keputusan berada di satu fungsi backend:

```php
RuleBasedRecommendationService::evaluateRecommendation(array $customerInput)
```

Tier yang diterapkan:

1. Rule yang mempunyai kondisi acara/adat/gender/rias.
2. Rule budget.
3. Rule tanpa kondisi atau Paket Custom.

Di dalam tier yang sama, rule diurutkan berdasarkan specificity, priority,
kemudian ID. Backend mengembalikan kode rule, ID paket, nama paket, alasan,
input normalized, status, availability, dan alternatif. Paket diambil dengan
ID database, harus aktif, tidak soft-deleted, mempunyai isi paket, dan lolos
pemeriksaan stok awal. Ketersediaan berdasarkan tanggal dan quantity divalidasi
secara atomik ketika customer mengisi checkout.

Riwayat disimpan pada `recommendation_histories` dan dihubungkan ke order.

## 5. Checkout, stok, dan harga

- Semua harga dibaca ulang dari database.
- Bundle memakai rumus:
  `harga * quantity * ceil(lama_sewa / durasi_termasuk)`.
- Deposit disimpan terpisah dan ikut ke total akhir.
- Item keranjang memakai tarif tiga harian:
  `harga_per_3_hari * quantity * ceil(lama_sewa / 3)`.
- `order_bundles.price`, `order_items.price`, dan total baris menjadi snapshot.
- `checkout_token` unik mencegah duplicate checkout.
- Variant dikunci dengan `lockForUpdate()`.
- Availability menghitung booking overlap dengan status order/booking yang
  masih memblokir. Order gagal/expired/refunded membatalkan booking sehingga
  slot dilepas.
- Reservasi menggunakan booking per tanggal; stok fisik tidak dikurangi
  permanen pada order gagal.

Status lama disimpan dalam format lowercase agar kompatibel:

- Order: `pending`, `confirmed`, `booked`, `in_progress`, `completed`,
  `success`, `cancelled`, `expired`.
- Payment: `pending`, `paid`, `failed`, `expired`, `refunded`.

## 6. Payment

- QRIS dibuat dari total order backend melalui `MidtransSnapService`.
- Webhook diproses oleh `MidtransNotificationService`.
- `signature_key` wajib dan diverifikasi menggunakan server key.
- `gross_amount` wajib sama dengan snapshot `orders.grand_total`.
- Nominal payment tidak diambil dari callback.
- Event disimpan pada `payment_events` dengan `event_key` unik.
- Callback duplikat mengembalikan sukses tanpa mengubah status dua kali.
- Signature tidak disimpan pada payload audit dan payload tidak ditulis penuh
  ke log aplikasi.
- Payment QRIS tidak dapat diedit/dihapus admin. Admin hanya dapat mencatat
  payment manual dengan nominal order resmi.

## 7. Migration dan data awal

Migration baru:

`2026_07_27_120000_synchronize_recommendation_checkout_and_payments.php`

`2026_07_30_120000_generalize_item_type_for_flexible_categories.php`

Perubahan utama:

- menambah `email_verified_at` pada `users`;
- menambah category, deposit, durasi, syarat, gambar, dan soft delete bundle;
- membuat `recommendation_histories`;
- menambah relasi rekomendasi, checkout token, quantity, durasi, deposit,
  fee, diskon, dan lokasi pada order;
- menambah idempotency/hash pada payment;
- membuat `payment_events`;
- menambah status order `expired`;
- menormalisasi enum/alias lama tanpa menghapus data.
- mengubah `items.item_type` dari enum sempit menjadi string terkontrol;
- menormalisasi `baju_adat` menjadi `pakaian` tanpa mengubah ID atau relasi;
- mempertahankan kategori karnaval yang sudah dibuat admin.

Seeder bersifat idempoten dan memakai kode unik:

- `WEDDING_JAVA_COMPLETE`
- `GRADUATION_WOMEN`
- `ECONOMY_PACKAGE`
- `CUSTOM_PACKAGE`

Rule awal:

- `WEDDING_JAVA_MAKEUP`
- `GRADUATION_WOMEN_MAKEUP`
- `LOW_BUDGET`
- `DEFAULT_CUSTOM`

## 8. Automated test

Hasil terakhir:

- `php artisan test`: 46 test lulus, 293 assertion.
- `vendor/bin/pint --test --dirty`: lulus untuk seluruh file yang diubah.
- `php -l`: 135 file PHP lulus tanpa error sintaks.
- `php artisan view:cache`: lulus.
- `npm run build`: lulus, 54 module ditransformasi.
- Migration test: seluruh migration berhasil dijalankan melalui
  `RefreshDatabase` pada SQLite in-memory.
- Proyek tidak mempunyai script ESLint atau TypeScript/typecheck; frontend
  menggunakan JavaScript biasa.

Skenario otomatis mencakup seluruh 10 kasus wajib, tampilan lima field
customer secara bersamaan, kewajiban seluruh input, sinkronisasi enum pada
form admin, validasi form/API, idempotensi seeder, dan penolakan customer
terhadap endpoint admin. Test item tambahan mencakup kompatibilitas
`baju_adat`, kesamaan form create/edit, pembuatan Pakaian Karnaval, visibilitas
di katalog customer, validasi jenis inventori, dan proteksi kategori terpakai.

## 9. Pengujian manual yang disarankan

1. Login admin, ubah harga salah satu paket, lalu cek harga baru di customer.
2. Isi rekomendasi Pernikahan/Jawa/Rias Ya/Budget Rendah dan pastikan paket
   wedding tetap dipilih.
3. Pilih tanggal dan varian, lanjut checkout tunai, lalu periksa order,
   booking, payment, deposit, durasi, dan snapshot di admin.
4. Ubah harga paket setelah order dibuat dan pastikan detail order lama tetap.
5. Checkout QRIS Sandbox, selesaikan pembayaran, lalu cek payment `paid`,
   order `confirmed`, booking `scheduled`, dan signed receipt.
6. Kirim ulang notifikasi yang sama dan pastikan hanya satu `payment_events`.
7. Biarkan QRIS kedaluwarsa dan jalankan aksi expire; pastikan booking batal
   dan slot tersedia kembali.
8. Nonaktifkan rule terlebih dahulu, lalu paket; paket tidak boleh tampil atau
   direkomendasikan.
9. Uji desktop dan mobile untuk form rekomendasi, checkout, dan admin paket.
10. Buat kategori Pakaian Karnaval, tambahkan item berjenis Pakaian, buat
    variannya, lalu pastikan item muncul di Katalog Pakaian dan dapat dipilih
    pada paket.

## 10. Environment dan cara menjalankan

Environment yang harus diisi:

- `APP_KEY`, `APP_URL`, `APP_TIMEZONE=Asia/Jakarta`
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`,
  `DB_PASSWORD`
- `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_MERCHANT_ID`,
  `MIDTRANS_IS_PRODUCTION`
- `SEED_ADMIN_PASSWORD`, `SEED_CUSTOMER_PASSWORD`
- konfigurasi mail jika verifikasi/reset password benar-benar dikirim

Perintah:

```bash
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
composer run dev
```

Notification URL Midtrans harus diarahkan ke:

`POST {APP_URL}/midtrans/notification`

## 11. Catatan keselamatan database saat audit

Konfigurasi test awal menonaktifkan SQLite walaupun test memakai
`RefreshDatabase`. Baseline test pertama karena itu menjalankan reset schema
pada database pengembangan `persewaan`. Binlog MySQL ditemukan dan replay
point-in-time dicoba pada database terpisah `persewaan_recovery`, tetapi replay
schema lama tidak menghasilkan baris transaksi historis yang dapat
diverifikasi. Database aplikasi sudah dimigrasikan dan diisi ulang dengan data
master idempoten (4 paket aktif, 4 rule, 6 item, 4 varian, dan 2 user); tidak ada
order lama yang berhasil dipulihkan.

`phpunit.xml` sekarang memaksa SQLite `:memory:` sehingga test tidak dapat lagi
menyentuh MySQL aplikasi. Database `persewaan_recovery` dipertahankan dan tidak
dihapus. Jika seharusnya ada transaksi lama, pemilik sistem perlu memberikan
backup SQL/off-site untuk pemulihan lebih lanjut.

## 12. Kelompok file yang berubah

- Konfigurasi: `.env.example`, `config/rental.php`, `phpunit.xml`, `README.md`.
- Request/support: `RecommendationRequest`, `CheckoutRequest`,
  `ProfileUpdateRequest`, `RentalOptions`, `ItemOptions`.
- Service: rule engine, rental pricing/availability, Midtrans notification,
  payment state, expiry; service Midtrans lama yang tidak digunakan dan
  menduplikasi webhook dihapus.
- Model: Bundle, Order, Payment, User, RecommendationRule,
  RecommendationHistory, PaymentEvent.
- Controller: Recommendation, Cart, Checkout, Bundle, Item, Rule, Order,
  Payment, Auth/Profile terkait.
- View: form rekomendasi/hasil, checkout bundle/cart, admin paket/item/rule,
  order/payment, auth/profile.
- Database: migration sinkronisasi dan generalisasi jenis item, hardening migration lama untuk test,
  seluruh seeder utama dan UserFactory.
- Test: test integrasi rekomendasi/checkout/payment dan penyesuaian test Breeze
  ke schema aplikasi.

Gunakan `git diff --stat` dan `git diff` untuk review lengkap per baris.
Status akhir mencakup 56 file tracked yang berubah/dihapus dan 13 file baru;
diff tracked berisi 2.165 penambahan dan 3.661 penghapusan (sebagian besar
karena penggabungan form duplikat menjadi partial bersama).
