# Dashboard admin EVL

## Mengaktifkan

1. Jalankan migrasi pada database EVL yang dituju dengan `php artisan migrate --force`.
2. Daftarkan akun dan verifikasi emailnya.
3. Dari terminal yang terhubung ke database yang sama, jalankan `php artisan evl:jadikan-admin alamat@email.com`.
4. Login memakai akun tersebut. Tautan **Dashboard Admin** akan muncul di navigasi.

Periksa konfigurasi database sebelum menjalankan perintah, terutama jika memakai Supabase produksi. Registrasi dan Google Login membuat akun pengguna biasa.

## Fitur

- Ringkasan jumlah pengguna, evaluasi, parameter aktif, dan perubahan admin terbaru.
- Pencarian pengguna serta pengaktifan dan penonaktifan akses akun pengguna.
- Pengaturan bobot 1–5 dan status aktif NIK, kartu pembayaran (debit/kredit), telepon, serta email.
- Perubahan parameter berlaku pada evaluasi baru. Hasil lama mempertahankan nilai tersimpan.
- Perubahan status dan parameter dicatat dalam log admin.

Akun admin tidak dapat dinonaktifkan melalui dashboard ini. Data referensi semantik akan ditambahkan saat integrasi OpenAI disetujui.
