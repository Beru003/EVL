<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semantic_references', function (Blueprint $table) {
            $table->id();
            $table->string('risk_code', 30);
            $table->foreign('risk_code')->references('code')->on('risk_parameters');
            $table->text('text');
            $table->boolean('is_active')->default(true);
            $table->json('embedding')->nullable();
            $table->string('embedding_model')->nullable();
            $table->timestamps();
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE semantic_references ENABLE ROW LEVEL SECURITY');
        }

        $examples = [
            'nik' => [
                'Nomor identitas kependudukan milik peserta tercantum dalam daftar.',
                'Data nomor induk penduduk digunakan untuk mengidentifikasi warga.',
                'Berkas memuat nomor identitas pada kartu tanda penduduk.',
            ],
            'credit_card' => [
                'Nomor kartu kredit pelanggan tercatat dalam laporan pembayaran.',
                'Data pembayaran mencakup nomor kartu kredit pemegang kartu.',
                'Daftar transaksi menyertakan nomor kartu kredit pengguna.',
            ],
            'phone' => [
                'Nomor telepon pribadi peserta tersedia pada daftar kontak.',
                'Dokumen memuat nomor ponsel yang dapat dihubungi langsung.',
                'Daftar anggota mencantumkan nomor telepon seluler pribadi.',
            ],
            'email' => [
                'Alamat email pribadi peserta tercantum dalam daftar.',
                'Dokumen mencantumkan alamat surat elektronik pelanggan.',
                'Daftar kontak memuat alamat email individu.',
            ],
        ];
        $now = now();
        foreach ($examples as $code => $texts) {
            foreach ($texts as $text) {
                DB::table('semantic_references')->insert([
                    'risk_code' => $code, 'text' => $text, 'is_active' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('semantic_references');
    }
};
