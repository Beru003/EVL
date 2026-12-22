<?php

namespace Tests\Unit;

use App\Services\DocumentRiskEvaluator;
use App\Services\SensitiveDataDetector;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DocumentRiskEvaluatorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Tests require an in-memory database.');
        }
        Artisan::call('migrate', ['--force' => true, '--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_12_12_000001_create_admin_settings_tables.php',
        ]]);
    }
    public function test_detects_and_masks_supported_patterns(): void
    {
        $text = 'NIK 3201012301010001, email demo@example.com, HP 081234567890, kartu 4111 1111 1111 1111.';
        $matches = (new SensitiveDataDetector)->detect($text);
        $this->assertEqualsCanonicalizing(['nik', 'email', 'phone', 'credit_card'], array_column($matches, 'type'));
        $this->assertStringNotContainsString('3201012301010001', json_encode($matches));
        $this->assertStringNotContainsString('4111111111111111', json_encode($matches));
    }

    public function test_debit_and_credit_card_numbers_share_one_category(): void
    {
        $matches = (new SensitiveDataDetector)->detect(
            'Debit Visa 4111 1111 1111 1111; kredit Amex 3782 822463 10005.'
        );
        $this->assertSame(['credit_card', 'credit_card'], array_column($matches, 'type'));
        $this->assertStringNotContainsString('378282246310005', json_encode($matches));
    }

    public function test_unique_counts_and_highest_score_follow_prototype_rules(): void
    {
        $evaluator = app(DocumentRiskEvaluator::class);
        $pages = [
            1 => '3201012301010001 demo@example.com',
            2 => '3201012301010001 demo@example.com',
        ];
        $result = $evaluator->evaluate($pages, 3);
        $this->assertSame(48, $result['score']);
        $this->assertSame(12, $result['raw_score']);
        $this->assertSame('Sedang', $result['category']);
        $this->assertSame(1, $result['findings'][0]['unique_count']);
        $this->assertSame([1, 2], $result['findings'][0]['pages']);
        $this->assertStringNotContainsString('demo@example.com', json_encode($result['preview']));
    }

    public function test_volume_and_category_boundaries_are_configurable(): void
    {
        $pages = [1 => implode(' ', array_map(fn ($i) => "user{$i}@example.com", range(1, 20)))];
        $result = app(DocumentRiskEvaluator::class)->evaluate($pages, 5);
        $this->assertSame(60, $result['score']);
        $this->assertSame('Tinggi', $result['category']);
        config(['evaluasi.volume_threshold' => 30]);
        $this->assertSame(40, app(DocumentRiskEvaluator::class)->evaluate($pages, 5)['score']);
    }

    public function test_maximum_score_and_legacy_results_use_the_new_scale(): void
    {
        $evaluator = app(DocumentRiskEvaluator::class);
        $pages = [1 => implode(' ', array_map(fn ($i) => '90000000000000'.sprintf('%02d', $i), range(1, 20)))];
        $result = $evaluator->evaluate($pages, 5);
        $this->assertSame(100, $result['score']);
        $this->assertSame('Tinggi', $result['category']);

        $legacy = $evaluator->normalizeStoredResult([
            'score' => 12, 'category' => 'Sedang',
            'findings' => [['score' => 12]],
            'rules' => ['impact_max' => 5],
        ]);
        $this->assertSame(48, $legacy['score']);
        $this->assertSame(48, $legacy['findings'][0]['score']);
    }

    public function test_empty_findings_do_not_claim_a_validated_low_risk(): void
    {
        $result = app(DocumentRiskEvaluator::class)->evaluate([1 => 'Materi kuliah'], 1);
        $this->assertSame(0, $result['score']);
        $this->assertSame('Tidak ada temuan', $result['category']);
    }
}
