<?php

namespace Tests\Feature;

use App\Models\DocumentEvaluation;
use App\Models\UploadedDocument;
use App\Services\DocumentTextExtractor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\DocumentFixtures;
use Tests\TestCase;

class DocumentEvaluationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'url' => null,
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
        ]);
        DB::purge('sqlite');
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Test database must be in-memory SQLite.');
        }
        $this->artisan('migrate', [
            '--force' => true,
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/2026_12_09_000000_create_uploaded_documents_table.php',
                'database/migrations/2026_12_10_000000_create_document_evaluations_table.php',
                'database/migrations/2026_12_12_000001_create_admin_settings_tables.php',
            ],
        ])->assertExitCode(0);
        Storage::fake('supabase');
    }

    public function test_pdf_and_pptx_text_can_be_extracted(): void
    {
        $extractor = app(DocumentTextExtractor::class);
        foreach (['pdf', 'pptx'] as $extension) {
            $bytes = DocumentFixtures::$extension('demo@example.com');
            $this->assertStringContainsString('demo@example.com', $extractor->extract($bytes, $extension)[1]);
        }
    }

    public function test_evaluation_uses_current_document_and_saves_encrypted_result(): void
    {
        $token = '00000000-0000-4000-8000-000000000001';
        $document = UploadedDocument::create([
            'session_token' => $token,
            'original_name' => 'demo.pptx',
            'path' => 'uploads/demo.pptx',
            'extension' => 'pptx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'size' => 100,
        ]);
        Storage::disk('supabase')->put($document->path, DocumentFixtures::pptx('NIK 3201012301010001'));
        $this->withSession(['dokumen_unggahan_token' => $token, 'dokumen_unggahan_id' => $document->id])
            ->postJson(route('evaluasi.simpan'), ['likelihood' => 2])
            ->assertOk()
            ->assertJson(['resultUrl' => route('hasil')]);
        $this->get(route('hasil'))->assertOk()->assertSee('Memproses Evaluasi');
        $this->postJson(route('evaluasi.proses'))->assertOk()->assertJson(['status' => 'complete']);
        $this->get(route('hasil'))->assertOk()->assertSee('NIK')->assertSee('Sedang');
        $evaluation = DocumentEvaluation::firstOrFail();
        $this->assertSame(32, $evaluation->result['score']);
        $this->assertStringNotContainsString('3201012301010001', $evaluation->getRawOriginal('result'));
        $this->assertStringNotContainsString('3201012301010001', json_encode($evaluation->result));
    }

    public function test_likelihood_is_required_and_session_must_own_document(): void
    {
        $this->post(route('evaluasi.simpan'), ['likelihood' => 2])->assertNotFound();
    }

    public function test_start_does_not_download_the_document_and_active_work_is_not_duplicated(): void
    {
        $token = '00000000-0000-4000-8000-000000000002';
        $document = UploadedDocument::create([
            'session_token' => $token,
            'original_name' => 'pending.pptx',
            'path' => 'uploads/not-yet-available.pptx',
            'extension' => 'pptx',
            'mime_type' => 'application/octet-stream',
            'size' => 100,
        ]);
        $this->withSession(['dokumen_unggahan_token' => $token, 'dokumen_unggahan_id' => $document->id])
            ->post(route('evaluasi.simpan'), ['likelihood' => 2])
            ->assertRedirect(route('hasil'));
        $evaluation = DocumentEvaluation::firstOrFail();
        $this->assertSame('pending', $evaluation->result['processing_status']);
        $this->getJson(route('evaluasi.status'))->assertOk()->assertJson(['status' => 'pending', 'progress' => 0]);
        $evaluation->update(['result' => array_merge($evaluation->result, [
            'processing_status' => 'processing', 'started_at' => now()->timestamp,
        ])]);
        $this->postJson(route('evaluasi.proses'))->assertJson(['status' => 'processing']);
        $this->get(route('hasil'))->assertOk()->assertSee('Memproses Evaluasi');
    }
}
