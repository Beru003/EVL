<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
## Deploy ke Vercel dengan Supabase

Proyek ini adalah aplikasi Laravel 12 dengan tampilan Blade. Deployment Vercel
menggunakan container FrankenPHP, sedangkan PostgreSQL Supabase menyimpan data
secara persisten. Vercel dan Supabase tidak menerima file `.env` dari repo;
atur rahasia sebagai Environment Variables di dashboard Vercel.

## Siapkan Supabase

1. Buat project Supabase dan buka **Connect**.
2. Pilih **Session Pooler**, lalu salin connection string PostgreSQL. Gunakan
   string lengkap yang diberikan Supabase; jangan menebak host atau username.
3. Simpan connection string sebagai `DB_URL` di Vercel. Gunakan password database
   yang telah di-encode URL jika mengandung karakter khusus.

## Environment Variables di Vercel

Tambahkan variabel berikut untuk Production, Preview, dan Development sesuai
kebutuhan:

| Nama | Nilai |
| --- | --- |
| `APP_KEY` | Kunci Laravel yang dibuat dengan `php artisan key:generate --show` |
| `APP_URL` | URL deployment atau domain aplikasi, termasuk `https://` |
| `DB_URL` | Connection string **Session Pooler** dari Supabase |
| `DB_SSLMODE` | `require` |
| `SUPABASE_STORAGE_ACCESS_KEY_ID` | S3 access key dari **Storage > Configuration > S3** |
| `SUPABASE_STORAGE_SECRET_ACCESS_KEY` | S3 secret key dari Supabase; simpan aman |
| `SUPABASE_STORAGE_REGION` | Region yang ditampilkan pada konfigurasi S3 Supabase |
| `SUPABASE_STORAGE_BUCKET` | `uploaded-files` |
| `SUPABASE_STORAGE_ENDPOINT` | Endpoint S3 yang ditampilkan Supabase, biasanya `https://<project-ref>.storage.supabase.co/storage/v1/s3` |

Jangan commit `.env`, `APP_KEY`, atau connection string database ke Git.
Skrip deployment sudah mengatur `APP_ENV=production`, `APP_DEBUG=false`,
database sessions, cache in-memory, queue sync, dan log ke stderr.

## Deploy

1. Push perubahan ini ke GitHub.
2. Import repository di Vercel dan gunakan root directory repository ini.
   Konfigurasi `vercel.json` memilih container untuk aplikasi Laravel.
3. Isi Environment Variables di atas, lalu deploy.
4. Jalankan migrasi Laravel **sekali** ke project Supabase, dari komputer dengan
   PHP 8.2+ dan ekstensi `pdo_pgsql` aktif, serta `.env` lokal yang berisi
   `DB_URL` Supabase:

   ```powershell
   php artisan migrate --force
   ```

   Ulangi migrasi setelah menambahkan migration baru. Jangan menjalankan migrasi
   setiap kali container start.

## Jalankan lokal

Untuk development, dibutuhkan PHP 8.2+, Composer, Node.js, dan ekstensi PHP
`pdo_pgsql`. Setelah dependency terpasang dan `.env` dibuat dari `.env.example`,
buat app key lalu jalankan:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm install
npm run dev
```

`npm run dev` menjalankan server Laravel dan Vite bersama-sama. Buka URL Laravel
yang tercetak di terminal.

## Penyimpanan file

Unggahan PDF, PPT, dan PPTX disimpan sebagai objek privat di Supabase Storage,
sedangkan nama file, tipe, ukuran, waktu unggah, dan lokasi objek dicatat di tabel
Postgres `uploaded_files`. Setiap upload tetap dibatasi maksimal 20 MB.

Sebelum menjalankan aplikasi:

1. Di Supabase buka **Storage > Files**, lalu buat bucket bernama `uploaded-files`.
   Biarkan bucket **private**.
2. Buka **Storage > Configuration > S3**, aktifkan S3, lalu buat access key dan
   secret key. Simpan secret key saat ditampilkan; Supabase tidak selalu
   menampilkannya kembali.
3. Salin endpoint serta region S3 yang tertera di halaman tersebut ke variabel
   `SUPABASE_STORAGE_ENDPOINT` dan `SUPABASE_STORAGE_REGION`. Masukkan kedua key
   ke variabel `SUPABASE_STORAGE_ACCESS_KEY_ID` dan
   `SUPABASE_STORAGE_SECRET_ACCESS_KEY`. Jangan kirim atau commit secret key.
4. Jalankan `php artisan migrate --force` agar tabel `uploaded_files` dibuat di
   database Supabase.

Bucket dan kunci S3 harus disiapkan sekali di Dashboard Supabase. Tabel metadata
dibuat oleh migration proyek; file tidak disimpan di disk lokal aplikasi.
