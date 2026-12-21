# Setup autentikasi EVL

## Email verifikasi Gmail

1. Aktifkan Verifikasi 2 Langkah pada akun Gmail pengirim.
2. Buat Sandi Aplikasi di https://myaccount.google.com/apppasswords jika tersedia untuk akun tersebut.
3. Isi variabel lingkungan berikut di `.env` lokal dan Vercel dengan nilai akun sendiri.

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=null
MAIL_USERNAME=alamat@gmail.com
MAIL_PASSWORD=sandi_aplikasi_google
MAIL_FROM_ADDRESS=alamat@gmail.com
MAIL_FROM_NAME=EVL
```

Gunakan Sandi Aplikasi tanpa spasi. Simpan kredensial hanya di lingkungan server. Gmail memiliki batas pengiriman dan ketersediaan Sandi Aplikasi bergantung pada akun.

Di Vercel, buka **Settings → Environment Variables** dan tambahkan variabel Gmail di atas untuk Production. Tambahkan `MAIL_TIMEOUT=8` dan pastikan `APP_URL` memakai URL HTTPS EVL. Redeploy setelah mengubah variabel. Pengiriman menggunakan SMTP secara langsung dengan batas waktu koneksi. Jika gagal, halaman verifikasi menampilkan pesan dan pengguna dapat mencoba kirim ulang. Periksa Runtime Logs untuk kategori kegagalan tanpa membagikan sandi.

## Login Google

1. Buka Google Cloud Console dan buat atau pilih proyek.
2. Konfigurasikan Google Auth Platform, termasuk audience dan pengguna pengujian bila aplikasi masih dalam mode testing.
3. Buat OAuth client ID dengan jenis Web application.
4. Tambahkan redirect URI yang persis sama dengan URL callback EVL, misalnya `http://localhost:8000/auth/google/callback` untuk lokal dan `https://DOMAIN-EVL/auth/google/callback` untuk produksi.
5. Simpan Client ID dan Client Secret sebagai variabel lingkungan berikut.

```dotenv
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

Di Vercel gunakan domain produksi pada `GOOGLE_REDIRECT_URI` dan `APP_URL`. Setelah mengubah variabel Vercel, lakukan redeploy. Untuk lokal jalankan `php artisan config:clear` dan `php artisan migrate`.

## Alur

- Daftar dengan email dan kata sandi, lalu klik tautan di email.
- Halaman verifikasi menampilkan pesan berhasil dan tautan kembali ke halaman masuk.
- Login menggunakan email dan kata sandi yang dibuat di EVL.
- Login Google dapat membuat akun terverifikasi saat pertama digunakan.
- Unggahan tanpa login tetap bisa dievaluasi dalam sesi tersebut. Unggahan itu tidak memiliki pemilik akun untuk riwayat.
