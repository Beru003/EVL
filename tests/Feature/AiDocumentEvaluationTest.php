<?php

namespace Tests\Feature;

use App\Models\SemanticReference;
use App\Services\AiDocumentEvaluation;
use App\Services\DocumentRiskEvaluator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiDocumentEvaluationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'evaluasi.ai_enabled' => true,
            'services.openai.key' => 'test-key',
        ]);
        DB::purge('sqlite');
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Tests require an in-memory database.');
        }
        Artisan::call('migrate', ['--force' => true]);
        SemanticReference::query()->delete();
        SemanticReference::create(['risk_code' => 'nik', 'text' => 'Referensi NIK', 'is_active' => true]);
        SemanticReference::create(['risk_code' => 'email', 'text' => 'Referensi email', 'is_active' => true]);
        Http::preventStrayRequests();
    }

    private function fakeApi(bool $fail = false): void
    {
        Http::fake(function ($request) use ($fail) {
            if ($fail) {
                return Http::response(['error' => 'private'], 429);
            }
            if (str_ends_with($request->url(), '/embeddings')) {
                $data = [];
                foreach ($request['input'] as $index => $text) {
                    $data[] = ['index' => $index, 'embedding' => str_contains(strtolower($text), 'nik') ? [1, 0] : [0, 1]];
                }

                return Http::response(['data' => array_reverse($data)]);
            }

            return Http::response(['output' => [['content' => [[
                'type' => 'output_text', 'text' => '{"summary":"Tinjau temuan.","recommendations":["Samarkan data."]}',
            ]]]]]);
        });
    }

    public function test_semantic_scores_include_regex_types_and_are_capped(): void
    {
        $this->fakeApi();
        $pages = [1 => 'NIK 3201012301010001 tercatat.', 2 => 'Email demo@example.com tercatat.'];
        $base = app(DocumentRiskEvaluator::class)->evaluate($pages, 3);
        $result = app(AiDocumentEvaluation::class)->enrich($base, $pages);
        $this->assertSame('complete', $result['ai_status']);
        $this->assertSame(48, $result['regex_score']);
        $this->assertSame(72, $result['semantic_score']);
        $this->assertSame(100, $result['score']);
        $this->assertCount(2, $result['semantic_findings']);
        $this->assertSame('Samarkan data.', $result['ai_recommendation']['recommendations'][0]);
        $this->assertNotNull(SemanticReference::firstOrFail()->embedding);
        $this->assertStringNotContainsString('3201012301010001', json_encode($result));
        Http::assertNotSent(fn ($request) => str_contains($request->body(), '3201012301010001') || str_contains($request->body(), 'demo@example.com'));
        $this->assertNotEmpty(array_filter($result['preview'][1], fn ($segment) => str_starts_with($segment['type'] ?? '', 'semantik:')));
    }

    public function test_api_failure_preserves_regex_and_marks_result_incomplete(): void
    {
        $this->fakeApi(true);
        $pages = [1 => 'Email demo@example.com tercatat.'];
        $base = app(DocumentRiskEvaluator::class)->evaluate($pages, 3);
        $result = app(AiDocumentEvaluation::class)->enrich($base, $pages);
        $this->assertSame('analysis_unavailable', $result['ai_status']);
        $this->assertSame($base['score'], $result['score']);
        $this->assertArrayNotHasKey('semantic_score', $result);

        $this->withoutVite();
        $document = new \App\Models\UploadedDocument(['original_name' => 'uji.pdf', 'extension' => 'pdf']);
        $evaluatedAt = now();
        $html = view('evaluasi.hasil', compact('document', 'result', 'evaluatedAt'))->render();
        $this->assertStringContainsString('Analisis AI belum tersedia.', $html);
        $this->assertStringContainsString('Rekomendasi berikut dibuat berdasarkan aturan sistem.', $html);
    }
}
