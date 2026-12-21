# Evaluasi regex EVL

## Mengubah nilai

Seluruh nilai berada di \`config/evaluasi.php\`.

- \`types\`: dampak dasar NIK 4, kartu kredit 4, telepon 3, email 2.
- \`volume_threshold\`: 20 nilai unik per jenis.
- \`volume_increment\`: tambahan 1 poin ketika ambang tercapai.
- \`impact_max\`: batas dampak 5.
- \`access\`: pilihan rencana akses yang dipakai sebagai pendekatan awal likelihood 1–5.
- \`categories\`: batas maksimum kategori, berurutan dari skor terkecil.

Nilai ini disepakati untuk prototipe dan masih memerlukan validasi ahli. Setelah mengubah konfigurasi, jalankan \`php artisan config:clear\`. Jika deployment memakai cache konfigurasi, bangun ulang cache saat deploy.

## Perhitungan

Regex mendeteksi NIK 16 digit, email, nomor seluler Indonesia, dan kandidat kartu kredit yang lolos pemeriksaan Luhn. Pola masih dapat menghasilkan temuan keliru atau melewatkan variasi format.

Setiap nilai unik dihitung sekali per jenis. Dampak naik saat jumlah mencapai ambang dan dibatasi oleh \`impact_max\`. Skor tiap jenis adalah dampak dikali nilai rencana akses. Skor dokumen menggunakan nilai tertinggi. Dokumen tanpa temuan ditampilkan sebagai “Tidak ada temuan” dengan skor 0.

Nilai akses berasal dari pilihan pengguna dan merupakan pendekatan prototipe terhadap kemungkinan kebocoran. Rencana akses memerlukan validasi bersama pembimbing. Nilai tersebut tidak mengukur frekuensi insiden aktual.

## Menjalankan

Jalankan \`composer install\`, \`npm ci\`, \`npm run build\`, \`php artisan migrate\`, dan \`php artisan config:clear\`. Unggah dokumen, pilih rencana akses di halaman pratinjau, lalu tekan Evaluasi.

PDF berbasis teks dan PPTX diproses langsung. PPT lama memerlukan LibreOffice Impress. Dockerfile memasangnya di image aplikasi. Pada Windows lokal, pasang LibreOffice dan atur \`SOFFICE_BINARY\` ke lokasi \`soffice.exe\` bila tidak tersedia di PATH. Dokumen hasil pindai memerlukan OCR yang belum tersedia.

Hasil disimpan terenkripsi menggunakan APP_KEY. Sorotan ditampilkan pada teks hasil ekstraksi di halaman hasil. Rekomendasi awal masih berbasis aturan. Analisis embedding dan rekomendasi OpenAI menunggu tahap berikutnya.

Lembar validasi untuk pembimbing tersedia di \`docs/lembar-validasi-evaluasi.docx\`.
