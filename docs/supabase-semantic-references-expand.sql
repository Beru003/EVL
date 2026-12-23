-- Jalankan setelah tabel semantic_references tersedia.
-- Menambah referensi yang belum ada, tanpa mengubah data admin.
BEGIN;
LOCK TABLE public.semantic_references IN EXCLUSIVE MODE;
WITH examples (ordinal, risk_code, text) AS (
    VALUES
        (1, 'nik', 'Nomor identitas kependudukan milik peserta tercantum dalam daftar.'),
        (2, 'nik', 'Data nomor induk penduduk digunakan untuk mengidentifikasi warga.'),
        (3, 'nik', 'Berkas memuat nomor identitas pada kartu tanda penduduk.'),
        (4, 'nik', 'Petugas mencatat NIK setiap pemohon dalam formulir pendaftaran.'),
        (5, 'nik', 'Kolom identitas nasional berisi nomor induk penduduk pemilik akun.'),
        (6, 'nik', 'Salinan KTP dilengkapi nomor identitas penduduk pemiliknya.'),
        (7, 'nik', 'Daftar penerima layanan menyertakan NIK masing-masing warga.'),
        (8, 'nik', 'Nomor pada KTP digunakan sebagai identitas unik peserta.'),
        (9, 'nik', 'Arsip administrasi menyimpan nomor induk kependudukan pemohon.'),
        (10, 'nik', 'Verifikasi warga dilakukan dengan mencocokkan nomor identitas pada KTP.'),
        (11, 'nik', 'Formulir perubahan alamat mencantumkan NIK kepala keluarga.'),
        (12, 'nik', 'Nomor identitas penduduk tertera pada bagian atas berkas permohonan.'),
        (13, 'nik', 'Rekap pendaftaran berisi nama dan nomor induk penduduk setiap anggota.'),
        (14, 'nik', 'Bukti registrasi mencantumkan nomor KTP pemohon.'),
        (15, 'nik', 'Petugas memasukkan nomor induk kependudukan untuk pemeriksaan identitas.'),
        (16, 'nik', 'Lampiran biodata memuat nomor identitas resmi warga Indonesia.'),
        (17, 'nik', 'Nomor KTP peserta ditampilkan dalam tabel hasil pemeriksaan berkas.'),
        (18, 'nik', 'Berkas kepesertaan mencatat nomor identitas penduduk sebagai pengenal.'),
        (19, 'nik', 'Dokumen verifikasi memuat NIK yang terhubung ke identitas pemohon.'),
        (20, 'nik', 'Data pemohon meliputi nomor induk penduduk yang tercantum pada KTP.'),
        (21, 'nik', 'Lembar registrasi warga menyediakan kolom terisi untuk nomor NIK.'),
        (22, 'nik', 'Daftar identitas anggota berisi nomor KTP masing-masing anggota.'),
        (23, 'nik', 'Nomor induk penduduk pemilik dokumen disalin ke arsip digital.'),
        (24, 'nik', 'Bukti penerimaan berkas mencatat nomor identitas kependudukan pemohon.'),
        (25, 'nik', 'Catatan layanan mengaitkan setiap warga dengan nomor KTP miliknya.'),
        (26, 'credit_card', 'Nomor kartu kredit pelanggan tercatat dalam laporan pembayaran.'),
        (27, 'credit_card', 'Data pembayaran mencakup nomor kartu kredit pemegang kartu.'),
        (28, 'credit_card', 'Daftar transaksi menyertakan nomor kartu kredit pengguna.'),
        (29, 'credit_card', 'Formulir pembayaran memuat nomor kartu debit nasabah.'),
        (30, 'credit_card', 'Nomor kartu pembayaran tercantum pada bukti transaksi pelanggan.'),
        (31, 'credit_card', 'Arsip tagihan menyimpan nomor kartu kredit yang digunakan untuk membayar.'),
        (32, 'credit_card', 'Lembar pembayaran mencatat nomor kartu debit pemilik rekening.'),
        (33, 'credit_card', 'Petugas mencatat nomor kartu kredit pada formulir pembayaran pelanggan.'),
        (34, 'credit_card', 'Rekap transaksi memuat nomor kartu pembayaran milik pembeli.'),
        (35, 'credit_card', 'Nomor kartu debit pengguna tercantum dalam catatan pembayaran.'),
        (36, 'credit_card', 'Berkas administrasi mencantumkan nomor kartu kredit pemohon.'),
        (37, 'credit_card', 'Rincian pembayaran berisi nomor kartu kredit yang digunakan nasabah.'),
        (38, 'credit_card', 'Daftar metode pembayaran menyertakan nomor kartu debit pelanggan.'),
        (39, 'credit_card', 'Formulir pengembalian dana memuat nomor kartu kredit pembeli.'),
        (40, 'credit_card', 'Catatan pembelian menyimpan nomor kartu pembayaran pemegang kartu.'),
        (41, 'credit_card', 'Dokumen rekonsiliasi mencatat nomor kartu kredit untuk setiap pembayaran.'),
        (42, 'credit_card', 'Nomor kartu debit pelanggan tertulis pada lembar transaksi.'),
        (43, 'credit_card', 'Tabel pembayaran menghubungkan pelanggan dengan nomor kartu kreditnya.'),
        (44, 'credit_card', 'Bukti pelunasan menyertakan nomor kartu debit pembayar.'),
        (45, 'credit_card', 'Arsip pemesanan memuat nomor kartu kredit yang dipakai saat checkout.'),
        (46, 'credit_card', 'Laporan kas mencatat nomor kartu pembayaran milik nasabah.'),
        (47, 'credit_card', 'Formulir transaksi mencantumkan nomor kartu kredit pelanggan yang membayar.'),
        (48, 'credit_card', 'Ringkasan pembayaran memuat nomor kartu debit pengguna.'),
        (49, 'credit_card', 'Dokumen penagihan menyertakan nomor kartu kredit pemilik tagihan.'),
        (50, 'credit_card', 'Daftar pembayaran mencatat nomor kartu debit yang digunakan pembeli.'),
        (51, 'phone', 'Nomor telepon pribadi peserta tersedia pada daftar kontak.'),
        (52, 'phone', 'Dokumen memuat nomor ponsel yang dapat dihubungi langsung.'),
        (53, 'phone', 'Daftar anggota mencantumkan nomor telepon seluler pribadi.'),
        (54, 'phone', 'Formulir pendaftaran berisi nomor HP pemohon.'),
        (55, 'phone', 'Biodata pelanggan mencantumkan nomor ponsel untuk dihubungi.'),
        (56, 'phone', 'Petugas menyimpan nomor telepon pribadi warga dalam arsip.'),
        (57, 'phone', 'Rekap peserta menyertakan nomor WhatsApp masing-masing anggota.'),
        (58, 'phone', 'Lembar kontak darurat mencatat nomor ponsel anggota keluarga.'),
        (59, 'phone', 'Daftar pelanggan berisi nomor telepon seluler untuk setiap akun.'),
        (60, 'phone', 'Berkas permohonan mencantumkan nomor HP yang dapat dihubungi.'),
        (61, 'phone', 'Nomor ponsel pemilik akun tertulis pada formulir layanan.'),
        (62, 'phone', 'Arsip keanggotaan memuat nomor telepon pribadi setiap anggota.'),
        (63, 'phone', 'Catatan pengiriman menyertakan nomor HP penerima paket.'),
        (64, 'phone', 'Tabel biodata menyimpan nomor telepon peserta kegiatan.'),
        (65, 'phone', 'Petugas menghubungi pemohon melalui nomor ponsel yang tercatat di berkas.'),
        (66, 'phone', 'Lembar reservasi mencantumkan nomor telepon seluler pelanggan.'),
        (67, 'phone', 'Daftar komunikasi memuat nomor WhatsApp peserta.'),
        (68, 'phone', 'Formulir pengaduan berisi nomor HP pelapor untuk tindak lanjut.'),
        (69, 'phone', 'Catatan layanan mencantumkan nomor ponsel pemilik permohonan.'),
        (70, 'phone', 'Bukti registrasi menyertakan nomor telepon pribadi pendaftar.'),
        (71, 'phone', 'Rekap administrasi mencatat nomor HP setiap pemilik dokumen.'),
        (72, 'phone', 'Daftar penerima layanan menyimpan nomor ponsel masing-masing.'),
        (73, 'phone', 'Nomor telepon seluler pemesan tercantum pada lembar pesanan.'),
        (74, 'phone', 'Dokumen keanggotaan mencantumkan nomor HP untuk menghubungi anggota.'),
        (75, 'phone', 'Berkas pelanggan berisi nomor telepon pribadi untuk konfirmasi.'),
        (76, 'email', 'Alamat email pribadi peserta tercantum dalam daftar.'),
        (77, 'email', 'Dokumen mencantumkan alamat surat elektronik pelanggan.'),
        (78, 'email', 'Daftar kontak memuat alamat email individu.'),
        (79, 'email', 'Formulir pendaftaran berisi alamat email pemohon.'),
        (80, 'email', 'Biodata pelanggan menyertakan alamat surat elektronik untuk komunikasi.'),
        (81, 'email', 'Petugas mencatat alamat email pribadi warga dalam arsip.'),
        (82, 'email', 'Rekap peserta memuat alamat email setiap anggota.'),
        (83, 'email', 'Lembar kontak mencantumkan alamat surat elektronik pemilik akun.'),
        (84, 'email', 'Daftar pelanggan berisi alamat email yang digunakan untuk masuk.'),
        (85, 'email', 'Berkas permohonan mencantumkan email pemohon untuk balasan.'),
        (86, 'email', 'Alamat email pemilik akun tertulis pada formulir layanan.'),
        (87, 'email', 'Arsip keanggotaan memuat alamat surat elektronik setiap anggota.'),
        (88, 'email', 'Catatan pengiriman menyertakan alamat email penerima pesanan.'),
        (89, 'email', 'Tabel biodata menyimpan alamat email peserta kegiatan.'),
        (90, 'email', 'Petugas mengirim konfirmasi ke alamat surat elektronik yang tercatat di berkas.'),
        (91, 'email', 'Lembar reservasi mencantumkan alamat email pelanggan.'),
        (92, 'email', 'Daftar komunikasi memuat alamat surat elektronik peserta.'),
        (93, 'email', 'Formulir pengaduan berisi email pelapor untuk tindak lanjut.'),
        (94, 'email', 'Catatan layanan mencantumkan alamat email pemilik permohonan.'),
        (95, 'email', 'Bukti registrasi menyertakan alamat email pendaftar.'),
        (96, 'email', 'Rekap administrasi mencatat email setiap pemilik dokumen.'),
        (97, 'email', 'Daftar penerima layanan menyimpan alamat surat elektronik masing-masing.'),
        (98, 'email', 'Alamat email pemesan tercantum pada lembar pesanan.'),
        (99, 'email', 'Dokumen keanggotaan mencantumkan email untuk menghubungi anggota.'),
        (100, 'email', 'Berkas pelanggan berisi alamat email pribadi untuk konfirmasi.')
), missing AS (
    SELECT e.*,
        row_number() OVER (PARTITION BY e.risk_code ORDER BY e.ordinal) AS position_in_code
    FROM examples e
    WHERE NOT EXISTS (
        SELECT 1 FROM public.semantic_references r
        WHERE r.risk_code = e.risk_code AND r.text = e.text
    )
), eligible AS (
    SELECT m.* FROM missing m
    WHERE m.position_in_code + (
        SELECT count(*) FROM public.semantic_references r WHERE r.risk_code = m.risk_code
    ) <= 25
), candidates AS (
    SELECT e.*, row_number() OVER (ORDER BY e.ordinal) AS position_total FROM eligible e
)
INSERT INTO public.semantic_references (risk_code, text, is_active, created_at, updated_at)
SELECT risk_code, text, true, now(), now() FROM candidates
WHERE position_total <= greatest(0, 100 - (SELECT count(*) FROM public.semantic_references));
COMMIT;
