-- Jalankan pada database Supabase EVL jika migrasi Laravel produksi belum dijalankan.
-- Membuat tabel dan mencatat migrasi yang sama dengan Laravel.
BEGIN;
LOCK TABLE public.migrations IN EXCLUSIVE MODE;
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM public.migrations WHERE migration = '2026_12_13_000000_create_semantic_references_table') THEN
        RETURN;
    END IF;

    CREATE TABLE public.semantic_references (
        id bigserial PRIMARY KEY,
        risk_code varchar(30) NOT NULL REFERENCES public.risk_parameters(code),
        text text NOT NULL,
        is_active boolean NOT NULL DEFAULT true,
        embedding json,
        embedding_model varchar(255),
        created_at timestamp(0) without time zone,
        updated_at timestamp(0) without time zone
    );
    ALTER TABLE public.semantic_references ENABLE ROW LEVEL SECURITY;

    INSERT INTO public.semantic_references (risk_code, text, is_active, created_at, updated_at)
    SELECT risk_code, text, true, now(), now() FROM (VALUES
        ('nik', 'Nomor identitas kependudukan milik peserta tercantum dalam daftar.'),
        ('nik', 'Data nomor induk penduduk digunakan untuk mengidentifikasi warga.'),
        ('nik', 'Berkas memuat nomor identitas pada kartu tanda penduduk.'),
        ('credit_card', 'Nomor kartu kredit pelanggan tercatat dalam laporan pembayaran.'),
        ('credit_card', 'Data pembayaran mencakup nomor kartu kredit pemegang kartu.'),
        ('credit_card', 'Daftar transaksi menyertakan nomor kartu kredit pengguna.'),
        ('phone', 'Nomor telepon pribadi peserta tersedia pada daftar kontak.'),
        ('phone', 'Dokumen memuat nomor ponsel yang dapat dihubungi langsung.'),
        ('phone', 'Daftar anggota mencantumkan nomor telepon seluler pribadi.'),
        ('email', 'Alamat email pribadi peserta tercantum dalam daftar.'),
        ('email', 'Dokumen mencantumkan alamat surat elektronik pelanggan.'),
        ('email', 'Daftar kontak memuat alamat email individu.')
    ) AS examples(risk_code, text);

    INSERT INTO public.migrations (migration, batch)
    SELECT '2026_12_13_000000_create_semantic_references_table', COALESCE(MAX(batch), 0) + 1
    FROM public.migrations;
END $$;
COMMIT;
