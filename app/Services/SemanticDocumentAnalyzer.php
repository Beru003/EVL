<?php

namespace App\Services;

use App\Models\SemanticReference;
use RuntimeException;

class SemanticDocumentAnalyzer
{
    public function __construct(private OpenAiClient $client, private DocumentPrivacyFilter $privacy) {}

    /**
     * Compare sentence-sized passages with active references.
     * Offsets refer to the original page text and remain server-side.
     */
    public function analyze(array $pages, array $types): array
    {
        $model = config('evaluasi.embedding_model');
        $threshold = config('evaluasi.semantic_similarity_threshold');
        if ($threshold < 0 || $threshold > 1) {
            throw new RuntimeException('Ambang semantik tidak valid.');
        }
        $references = SemanticReference::where('is_active', true)->whereIn('risk_code', array_keys($types))->get();
        if ($references->isEmpty()) {
            throw new RuntimeException('Referensi semantik aktif belum tersedia.');
        }

        $passages = [];
        foreach ($pages as $page => $text) {
            $parts = preg_split('/(?<=[.!?])\s+|[\r\n]+/u', $text, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_OFFSET_CAPTURE);
            if ($parts === false) {
                throw new RuntimeException('Teks dokumen tidak valid.');
            }
            foreach ($parts as [$part, $offset]) {
                $trimmed = trim($part);
                if ($trimmed === '' || ! preg_match('/\p{L}/u', $trimmed)) {
                    continue;
                }
                $offset += strpos($part, $trimmed);
                if (strlen($trimmed) > 4000 || count($passages) >= config('evaluasi.semantic_max_segments')) {
                    throw new RuntimeException('Dokumen melebihi batas analisis semantik.');
                }
                $passages[] = ['page' => $page, 'offset' => $offset, 'length' => strlen($trimmed), 'text' => $this->privacy->redact($trimmed)];
            }
        }
        $missing = $references->filter(fn ($reference) => $reference->embedding_model !== $model || empty($reference->embedding))->values();
        foreach ($missing->chunk(64) as $chunk) {
            $texts = $chunk->map(fn ($reference) => $this->privacy->redact($reference->text))->all();
            $vectors = $this->client->embeddings($texts, $model);
            foreach ($chunk->values() as $index => $reference) {
                // Do not cache an outdated vector if an admin edited the text during the request.
                SemanticReference::whereKey($reference->id)->where('text', $reference->text)->update([
                    'embedding' => json_encode($vectors[$index], JSON_THROW_ON_ERROR),
                    'embedding_model' => $model,
                ]);
                $reference->embedding = $vectors[$index];
                $reference->embedding_model = $model;
            }
        }
        $texts = array_values(array_unique(array_column($passages, 'text')));
        $vectors = [];
        foreach (array_chunk($texts, 64) as $chunk) {
            foreach ($this->client->embeddings($chunk, $model) as $index => $vector) {
                $vectors[$chunk[$index]] = $vector;
            }
        }

        $findings = [];
        $highlights = [];
        foreach ($passages as $passage) {
            $matches = [];
            foreach ($references as $reference) {
                $similarity = $this->cosine($vectors[$passage['text']], $reference->embedding);
                $code = $reference->risk_code;
                if ($similarity >= $threshold && $similarity > ($matches[$code] ?? -1)) {
                    $matches[$code] = $similarity;
                }
            }
            if ($matches === []) {
                continue;
            }
            foreach ($matches as $code => $similarity) {
                $findings[$code] ??= ['type' => $code, 'label' => $types[$code]['label'], 'impact' => $types[$code]['impact'], 'pages' => [], 'similarity' => 0];
                $findings[$code]['pages'][$passage['page']] = true;
                $findings[$code]['similarity'] = max($findings[$code]['similarity'], $similarity);
            }
            arsort($matches);
            $code = array_key_first($matches);
            $highlights[$passage['page']][] = ['offset' => $passage['offset'], 'length' => $passage['length'], 'type' => 'semantik:'.$code];
        }
        foreach ($findings as &$finding) {
            $finding['pages'] = array_keys($finding['pages']);
            $finding['similarity'] = round($finding['similarity'], 4);
        }

        return ['findings' => array_values($findings), 'highlights' => $highlights];
    }

    public function cosine(array $a, array $b): float
    {
        if (count($a) !== count($b) || $a === []) {
            throw new RuntimeException('Dimensi embedding tidak sesuai.');
        }
        $dot = $aa = $bb = 0.0;
        foreach ($a as $i => $value) {
            $other = $b[$i] ?? null;
            if (! is_numeric($value) || ! is_numeric($other)) {
                throw new RuntimeException('Vektor embedding tidak valid.');
            }
            $dot += $value * $other;
            $aa += $value * $value;
            $bb += $other * $other;
        }
        if ($aa <= 0 || $bb <= 0 || ! is_finite($dot + $aa + $bb)) {
            throw new RuntimeException('Vektor embedding tidak valid.');
        }

        return max(-1.0, min(1.0, $dot / (sqrt($aa) * sqrt($bb))));
    }
}
