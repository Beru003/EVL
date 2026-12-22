# Evaluasi regex EVL

## Mengubah nilai

Nilai prototipe berada di `config/evaluasi.php`.

- `types` mengatur dampak dasar NIK 4, kartu pembayaran (debit/kredit) 4, telepon 3, email 2.
- `volume_threshold` bernilai 20 data unik per jenis.
- `volume_increment` menambah 1 poin ketika ambang tercapai.
- `impact_max` membatasi dampak hingga 5.
- `access` mengatur pilihan rencana akses pada skala 1–5.
- `score_max` mengatur skala tampilan hingga 100.
- `categories` mengatur batas maksimum kategori pada skala tampilan.

Setelah mengubah konfigurasi, jalankan `php artisan config:clear`. Bobot dan ambang masih memerlukan validasi ahli.

## Perhitungan

Regex mendeteksi NIK, email, nomor seluler Indonesia, dan kandidat kartu pembayaran debit/kredit yang lolos pemeriksaan Luhn. Jenis debit atau kredit tidak dapat dipastikan dari nomor saja. Temuan dapat memerlukan pemeriksaan manual.

Setiap nilai unik dihitung sekali per jenis. Dampak naik saat jumlah mencapai ambang, hingga batas `impact_max`. Skor dasar tiap jenis adalah dampak dikali nilai rencana akses. Skor dokumen menggunakan nilai tertinggi.

Skor tampilan = (skor dasar / skor dasar maksimum) × 100. Dengan konfigurasi awal, skor dasar maksimum adalah 25. Contoh 12/25 menjadi 48/100.

Kategori prototipe pada skala 100

| Skor | Kategori |
| --- | --- |
| 0–19 | Rendah |
| 20–59 | Sedang |
| 60–100 | Tinggi |

Skor 0 ditampilkan sebagai “Tidak ada temuan”. Hasil lama dikonversi saat ditampilkan.

Nilai akses merupakan pendekatan prototipe terhadap kemungkinan kebocoran. Nilai ini berasal dari pilihan pengguna dan tidak mengukur frekuensi insiden aktual.

## Menjalankan

Unggah PDF berbasis teks atau PPTX, pilih rencana akses di halaman pratinjau, lalu tekan Evaluasi. PPT lama memerlukan LibreOffice Impress. Dokumen hasil pindai memerlukan OCR yang belum tersedia.

Hasil disimpan terenkripsi menggunakan APP_KEY. Sorotan ditampilkan pada teks hasil ekstraksi. Rekomendasi awal berbasis aturan. Analisis embedding dan rekomendasi OpenAI belum diaktifkan.

Lembar validasi tersedia di `docs/lembar-validasi-evaluasi.docx`.
