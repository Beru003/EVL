# Integrasi OpenAI EVL

## Konfigurasi

Simpan `OPENAI_API_KEY` hanya pada server melalui `.env` lokal dan Environment Variables Vercel. Jangan commit key.

Nilai bawaan menggunakan `text-embedding-3-small`, `gpt-6-luna`, dan ambang `EVL_SEMANTIC_THRESHOLD=0.70`. Model dapat diubah melalui `OPENAI_EMBEDDING_MODEL` dan `OPENAI_RECOMMENDATION_MODEL`. Atur `EVL_AI_ENABLED=false` untuk menonaktifkan panggilan API.

## Migrasi

Jalankan `php artisan migrate --force` pada koneksi database tujuan yang sudah dipastikan benar. Untuk Supabase SQL Editor, gunakan `docs/supabase-semantic-references.sql` sebagai alternatif setelah migrasi admin tersedia. Skrip tersebut mengaktifkan RLS dan mencatat migrasi. Terapkan migrasi sebelum menguji evaluasi pada deployment baru.

Migrasi `2026_12_23_000000_expand_semantic_references` menambah contoh sintetis hingga 100 referensi, dengan target 25 per jenis. Data yang sudah ada dipertahankan. Untuk Supabase SQL Editor, jalankan juga `docs/supabase-semantic-references-expand.sql` setelah tabel tersedia. Skrip dapat dijalankan ulang. Daftar sumber berada di `database/data/semantic_references.php`. Setelah mengubah daftar, perbarui skrip SQL dengan `php scripts/generate-semantic-reference-sql.php`.

Batas 100 berlaku untuk penambahan oleh migrasi dan skrip ini. Referensi yang sudah ada tetap dipertahankan, termasuk jika jumlahnya telah melebihi batas. Admin masih dapat mengelola referensi melalui dashboard. Embedding dibuat saat referensi digunakan dalam evaluasi.

## Alur evaluasi

1. Regex mendeteksi data terstruktur. Nilai yang terdeteksi disamarkan sebelum teks dikirim untuk embedding.
2. Setiap potongan teks dibandingkan dengan referensi aktif menggunakan cosine similarity. Referensi dikelola admin dan embedding disimpan untuk penggunaan ulang.
3. Setiap jenis semantik yang mencapai ambang menyumbang sekali, memakai bobot dampak jenis tersebut dan rencana akses. Kontribusi semantik ditambahkan ke skor regex meskipun jenisnya sama. Skor akhir dibatasi 100.
4. Ringkasan temuan dikirim ke Responses API untuk rekomendasi. Teks dokumen asli tidak disertakan dalam permintaan rekomendasi.

Ambang 0,70 dan aturan penjumlahan merupakan prototipe untuk validasi. Kemiripan dapat menandai penyebutan atau penyangkalan tanpa paparan data nyata. Pola penyamaran juga dapat melewatkan jenis informasi sensitif lain. Gunakan dokumen sintetis saat demonstrasi.

Jika API gagal atau teks melebihi 200 potongan, hasil regex tetap tersedia dengan pemberitahuan bahwa analisis semantik belum selesai. Permintaan evaluasi berjalan sinkron dan dokumen besar dapat mencapai batas waktu platform.
