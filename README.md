# Sistem-Kasir-CRUD

Aplikasi kasir multi-role berbasis Laravel 12, MySQL, dan Bootstrap 5.

## Fitur pada starter ini
- Login/logout berbasis session Laravel, regenerasi session saat login, dan CSRF.
- Role: `superadmin`, `admin`, `karyawan`, `pelanggan` dengan middleware RBAC.
- CRUD produk, pelanggan, dan supplier (role admin/superadmin).
- Pembuatan transaksi dengan validasi stok, penguncian row saat transaksi, pengurangan stok atomik, diskon, pembayaran, dan kembalian.
- Dashboard, katalog pelanggan, dan riwayat transaksi pelanggan.
- Migration, seeder, serta direktori pengujian.

> Catatan cakupan: paket ini adalah source implementation untuk ditempelkan ke instalasi Laravel 12 bersih. Manajemen akun pengguna, CRUD kategori, pembelian/restock supplier, pembatalan/refund transaksi, ekspor laporan, dan integrasi payment gateway belum diimplementasikan pada versi awal ini. Jangan gunakan akun demo atau konfigurasi debug untuk produksi.

## Persyaratan
- PHP 8.2+ dan ekstensi Laravel yang dibutuhkan
- Composer 2
- MySQL 8+

## Instalasi
1. Buat project Laravel 12: `composer create-project laravel/laravel:^12.0 sistem-kasir`
2. Salin seluruh folder/file dari paket ini ke root project Laravel (gabungkan folder `app`, `database`, `resources`, `routes`, serta file `composer.json` dan `.env.example`).
3. Jalankan `composer install`.
4. Salin `.env.example` menjadi `.env`, lalu sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD.
5. Buat database MySQL bernama `sistem_kasir`.
6. Jalankan `php artisan key:generate`.
7. Tambahkan alias middleware pada `bootstrap/app.php` di dalam callback `withMiddleware`:

```php
use Illuminate\Foundation\Configuration\Middleware;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias(['role' => \App\Http\Middleware\EnsureUserHasRole::class]);
})
```

8. Jalankan `php artisan migrate --seed`.
9. Jalankan `php artisan serve` dan buka `http://127.0.0.1:8000`.

## Akun demo
Semua akun demo memiliki password awal `ChangeMe123!`:

| Role | Email |
|---|---|
| Superadmin | superadmin@example.com |
| Admin | admin@example.com |
| Karyawan | karyawan@example.com |
| Pelanggan | pelanggan@example.com |

Ganti seluruh password demo sebelum aplikasi digunakan bersama orang lain. Seeder hanya untuk lingkungan development.

## Menjalankan pengujian
`php artisan test`

## Keamanan dan batasan
- Jangan commit `.env`; gunakan `.env.example` tanpa kredensial.
- Terapkan HTTPS, backup database, rate limiting login, audit log, dan kebijakan password sebelum produksi.
- Pengelolaan role akun harus dibatasi ketat. Untuk produksi, tambahkan alur pembuatan akun oleh superadmin dan audit perubahan role.
- Harga dan stok transaksi diproses di server; jangan mempercayai nilai harga dari browser.
- Tampilan Bootstrap menggunakan CDN; untuk deployment offline, gunakan Vite/npm dan simpan aset lokal.
