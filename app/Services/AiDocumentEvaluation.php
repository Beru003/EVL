<?php

namespace App\Services;

use Throwable;

class AiDocumentEvaluation
{
    public function __construct(
        private SemanticDocumentAnalyzer $analyzer,
        private DocumentPreviewHighlighter $highlighter,
        private OpenAiClient $client,
    ) {}

    public function enrich(array $result, array $pages, ?callable $onAnalysisComplete = null): array
    {
        if (! config('evaluasi.ai_enabled') || ! config('services.openai.key')) {
            $result['ai_status'] = 'disabled';

            return $result;
        }
        $baseResult = $result;
        $result['regex_score'] = $result['score'];
        try {
            $types = $result['rules']['types'];
            $analysis = $this->analyzer->analyze($pages, $types);
            $semanticScore = 0;
            foreach ($analysis['findings'] as &$finding) {
                $finding['score'] = (int) round($finding['impact'] * $result['likelihood'] / $result['raw_max'] * $result['score_max']);
                // Each semantic type contributes once, including types also found by regex.
                $semanticScore += $finding['score'];
            }
            unset($finding);
            $result['semantic_score'] = $semanticScore;
            $result['semantic_findings'] = $analysis['findings'];
            $result['semantic_threshold'] = config('evaluasi.semantic_similarity_threshold');
            $result['score'] = min($result['score_max'], $result['regex_score'] + $semanticScore);
            $result['category'] = $result['score'] === 0 ? 'Tidak ada temuan' : 'Tinggi';
            foreach (config('evaluasi.categories') as $range) {
                if ($result['score'] > 0 && $result['score'] <= $range['max']) {
                    $result['category'] = $range['label'];
                    break;
                }
            }
            $result['preview'] = $this->highlighter->build($pages, $analysis['highlights'], $types);
            $result['ai_status'] = 'analyzed';
        } catch (Throwable $exception) {
            // Never expose API errors or document content. Make the partial result explicit.
            $baseResult['ai_status'] = 'analysis_unavailable';

            return $baseResult;
        }

        if ($onAnalysisComplete !== null) {
            $onAnalysisComplete();
        }
        try {
            $summary = [
                'score' => $result['score'], 'category' => $result['category'],
                'access' => $result['access_label'], 'regex' => $result['findings'],
                'semantic' => $result['semantic_findings'],
            ];
            $schema = [
                'type' => 'object', 'additionalProperties' => false,
                'properties' => [
                    'summary' => ['type' => 'string'],
                    'recommendations' => ['type' => 'array', 'items' => ['type' => 'string']],
                ],
                'required' => ['summary', 'recommendations'],
            ];
            $response = $this->client->structuredResponse(json_encode($summary, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), config('evaluasi.recommendation_model'), $schema);
            if (! is_string($response['summary'] ?? null) || ! is_array($response['recommendations'] ?? null)
                || array_filter($response['recommendations'], fn ($item) => ! is_string($item))) {
                throw new \RuntimeException('Format rekomendasi tidak valid.');
            }
            $result['ai_recommendation'] = $response;
            $result['ai_status'] = 'complete';
        } catch (Throwable $exception) {
            $result['ai_status'] = 'recommendation_unavailable';
        }

        return $result;
    }
}
