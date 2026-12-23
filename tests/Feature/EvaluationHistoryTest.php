<?php

namespace Tests\Feature;

use App\Models\DocumentEvaluation;
use App\Models\UploadedDocument;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\DocumentFixtures;
use Tests\TestCase;

class EvaluationHistoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
        ]);
        DB::purge('sqlite');
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Tests require an in-memory database.');
        }
        Artisan::call('migrate', ['--force' => true]);
        Storage::fake('supabase');
    }

    public function test_evaluation_appears_only_in_owners_history(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'password123']);
        $other = User::create(['name' => 'Other', 'email' => 'other@example.com', 'password' => 'password123']);
        $owner->forceFill(['email_verified_at' => now()])->save();
        $other->forceFill(['email_verified_at' => now()])->save();
        $owner->refresh();
        $other->refresh();
        $token = '00000000-0000-4000-8000-000000000001';
        $document = UploadedDocument::create([
            'user_id' => $owner->id,
            'session_token' => $token,
            'original_name' => 'owner.pptx',
            'path' => 'uploads/owner.pptx',
            'extension' => 'pptx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'size' => 100,
        ]);
        Storage::disk('supabase')->put($document->path, DocumentFixtures::pptx('demo@example.com'));
        $this->actingAs($owner)->withSession([
            'dokumen_unggahan_token' => $token,
            'dokumen_unggahan_id' => $document->id,
        ])->post(route('evaluasi.simpan'), ['likelihood' => 3])->assertRedirect(route('hasil'));
        $this->postJson(route('evaluasi.proses'))->assertOk()->assertJson(['status' => 'complete']);

        $evaluation = DocumentEvaluation::where('uploaded_file_id', $document->id)->firstOrFail();
        $this->get(route('riwayat'))->assertOk()->assertSee('owner.pptx');
        $this->get(route('riwayat.hasil', $evaluation->id))->assertOk()->assertSee('owner.pptx');
        $this->get(route('riwayat.berkas', $evaluation->id))->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post(route('riwayat.ulang', $evaluation->id))->assertRedirect(route('pratinjau'));
        $this->actingAs($other)->get(route('riwayat'))->assertOk()->assertDontSee('owner.pptx');
        $this->get(route('riwayat.hasil', $evaluation->id))->assertNotFound();
        $this->get(route('riwayat.berkas', $evaluation->id))->assertNotFound();
        $this->postJson(route('riwayat.proses', $evaluation->id))->assertNotFound();
        $this->getJson(route('riwayat.status', $evaluation->id))->assertNotFound();
        $this->post(route('riwayat.ulang', $evaluation->id))->assertNotFound();
        $this->get(route('hasil'))->assertRedirect(route('unggah'));
    }

    public function test_verified_user_can_open_empty_history(): void
    {
        $user = User::create(['name' => 'Demo', 'email' => 'empty@example.com', 'password' => 'password123']);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($user->refresh())->get(route('riwayat'))
            ->assertOk()
            ->assertSee('Nama Dokumen')
            ->assertSee('Belum ada evaluasi tersimpan untuk akun ini.');
    }

    public function test_history_displays_upload_time_in_configured_timezone(): void
    {
        config(['evaluasi.display_timezone' => 'Asia/Jakarta']);
        $user = User::create(['name' => 'Demo', 'email' => 'time@example.com', 'password' => 'password123']);
        $user->forceFill(['email_verified_at' => now()])->save();
        $document = UploadedDocument::create([
            'user_id' => $user->id, 'session_token' => '00000000-0000-4000-8000-000000000003',
            'original_name' => 'demo.pptx', 'path' => 'uploads/demo.pptx',
            'extension' => 'pptx', 'mime_type' => 'application/octet-stream', 'size' => 100,
        ]);
        DB::table('uploaded_files')->where('id', $document->id)->update(['created_at' => '2026-12-23 07:40:00']);
        DocumentEvaluation::create(['uploaded_file_id' => $document->id, 'result' => ['processing_status' => 'pending']]);

        $this->actingAs($user->refresh())->get(route('riwayat'))->assertOk()->assertSee('23/12/2026 14:40');
    }

    public function test_guests_cannot_open_history(): void
    {
        $this->get(route('riwayat'))->assertRedirect(route('masuk'));
        $this->get(route('riwayat.hasil', 1))->assertRedirect(route('masuk'));
        $this->get(route('riwayat.berkas', 1))->assertRedirect(route('masuk'));
    }
}
