# Checklist pengembangan EVL

Urutan kerja sesuai rencana pengguna. Centang setelah pekerjaan selesai dan terverifikasi.

## 1. Integrasi OpenAI

- [ ] Sepakati data referensi risiko dan aturan penyimpanannya.
- [ ] Siapkan penyimpanan embedding dan konfigurasi API di server.
- [ ] Sepakati privasi, penyamaran data, dan teks yang boleh dikirim ke OpenAI.
- [ ] Buat embedding referensi dan teks dokumen, lalu hitung kemiripan.
- [ ] Sepakati ambang kemiripan dan cara menggabungkan temuan semantik dengan regex.
- [ ] Tampilkan sorotan temuan dan hitung skor sesuai aturan yang disepakati.
- [ ] Buat rekomendasi mitigasi berbasis hasil evaluasi.
- [ ] Uji hasil, kegagalan API, dan biaya penggunaan.

## 2. Login dan register

- [x] Implementasikan registrasi dan login pengguna, termasuk alur verifikasi email dan Google OAuth di kode.
- [x] Terapkan validasi, hashing kata sandi, dan pengelolaan sesi.
- [ ] Batasi akses dokumen dan hasil evaluasi sesuai pemilik.
- [x] Uji login, logout, registrasi, dan akses tanpa izin secara lokal dengan layanan email dan Google tiruan.
- [ ] Uji pengiriman Gmail dan Google OAuth dengan kredensial nyata setelah konfigurasi.

## 3. Perbaikan diagram skripsi Bab 3

- [ ] Cocokkan flowchart dengan alur implementasi.
- [ ] Perbarui use case untuk pengguna dan admin.
- [ ] Perbarui activity diagram sesuai alur evaluasi.
- [ ] Cocokkan ERD dengan tabel dan relasi aktual.
- [ ] Periksa konsistensi istilah, nomor gambar, dan penjelasan.

## 4. Penulisan Bab 4

- [ ] Susun hasil implementasi tiap modul.
- [ ] Dokumentasikan tampilan dan alur penggunaan.
- [ ] Susun hasil pengujian fitur dan evaluasi deteksi.
- [ ] Bahas hasil, keterbatasan, dan kesesuaiannya dengan tujuan penelitian.

## 5. Riwayat evaluasi

- [x] Tampilkan daftar evaluasi milik pengguna.
- [x] Sediakan detail skor, temuan, dan rekomendasi.
- [ ] Tambahkan pencarian atau filter bila disepakati.
- [x] Uji pembatasan akses riwayat.

## 6. Dashboard admin

- [x] Sepakati hak akses dan lindungi halaman admin.
- [x] Sediakan pengelolaan status akses pengguna.
- [x] Sediakan pengelolaan parameter risiko dan bobot.
- [ ] Sediakan pengelolaan referensi risiko dan pembaruan embedding.
- [x] Uji perubahan konfigurasi serta catat aktivitas admin.

## Catatan kerja

Bahas keputusan besar dan kecil bersama pengguna sebelum implementasi. Tandai aturan penelitian yang masih berupa prototipe dan perlu validasi pembimbing.
