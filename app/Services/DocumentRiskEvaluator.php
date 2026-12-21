<?php

namespace App\Services;

use RuntimeException;

class DocumentRiskEvaluator
{
    public function __construct(private SensitiveDataDetector $detector, private RiskSettings $settings) {}

    public function evaluate(array $pages, int $likelihood): array
    {
        if (! isset(config('evaluasi.access')[$likelihood])) {
            throw new RuntimeException('Rencana akses tidak valid.');
        }
        if (strlen(implode('', $pages)) > 1024 * 1024) {
            throw new RuntimeException('Teks dokumen melebihi batas pemrosesan.');
        }
        if (trim(implode('', $pages)) === '') {
            throw new RuntimeException('Tidak ada teks yang dapat diekstrak. Dokumen hasil pindai memerlukan OCR.');
        }

        $types = $this->settings->types();
        $unique = [];
        $locations = [];
        $preview = [];
        foreach ($pages as $number => $text) {
            $matches = $this->detector->detect($text);
            $segments = [];
            $cursor = 0;
            foreach ($matches as $match) {
                $type = $match['type'];
                if (isset($types[$type])) {
                    $unique[$type][$match['fingerprint']] = true;
                    $locations[$type][$number] = true;
                }
                if ($match['offset'] > $cursor) {
                    $segments[] = ['text' => substr($text, $cursor, $match['offset'] - $cursor)];
                }
                $segments[] = isset($types[$type])
                    ? ['text' => $match['masked'], 'type' => $type]
                    : ['text' => $match['masked']];
                $cursor = $match['offset'] + $match['length'];
            }
            if ($cursor < strlen($text)) {
                $segments[] = ['text' => substr($text, $cursor)];
            }
            if ($matches) {
                $preview[$number] = $segments;
            }
        }

        $findings = [];
        $rawScore = 0;
        $rawMax = config('evaluasi.impact_max') * max(array_keys(config('evaluasi.access')));
        $scoreMax = config('evaluasi.score_max');
        foreach ($types as $type => $rule) {
            $count = count($unique[$type] ?? []);
            if ($count === 0) {
                continue;
            }
            $impact = min(
                config('evaluasi.impact_max'),
                $rule['impact'] + ($count >= config('evaluasi.volume_threshold') ? config('evaluasi.volume_increment') : 0)
            );
            $typeScore = $impact * $likelihood;
            $rawScore = max($rawScore, $typeScore);
            $findings[] = [
                'type' => $type,
                'label' => $rule['label'],
                'unique_count' => $count,
                'pages' => array_keys($locations[$type]),
                'impact' => $impact,
                'raw_score' => $typeScore,
                'score' => $this->scaleScore($typeScore, $rawMax, $scoreMax),
            ];
        }
        $score = $this->scaleScore($rawScore, $rawMax, $scoreMax);
        $category = 'Tidak ada temuan';
        if ($score > 0) {
            foreach (config('evaluasi.categories') as $range) {
                if ($score <= $range['max']) {
                    $category = $range['label'];
                    break;
                }
            }
        }

        return [
            'score' => $score,
            'raw_score' => $rawScore,
            'score_max' => $scoreMax,
            'raw_max' => $rawMax,
            'category' => $category,
            'likelihood' => $likelihood,
            'access_label' => config('evaluasi.access')[$likelihood],
            'findings' => $findings,
            'preview' => $preview,
            'rules' => [
                'types' => $types,
                'volume_threshold' => config('evaluasi.volume_threshold'),
                'volume_increment' => config('evaluasi.volume_increment'),
                'impact_max' => config('evaluasi.impact_max'),
                'categories' => config('evaluasi.categories'),
            ],
        ];
    }

    /** Present previously saved 0–25 results on the same 0–100 scale. */
    public function normalizeStoredResult(array $result): array
    {
        if (isset($result['score_max'])) {
            return $result;
        }
        $rawMax = ($result['rules']['impact_max'] ?? 5) * 5;
        $scoreMax = config('evaluasi.score_max');
        $result['raw_max'] = $rawMax;
        $result['score_max'] = $scoreMax;
        $result['raw_score'] = $result['score'];
        $result['score'] = $this->scaleScore($result['raw_score'], $rawMax, $scoreMax);
        foreach ($result['findings'] as &$finding) {
            $finding['raw_score'] = $finding['score'];
            $finding['score'] = $this->scaleScore($finding['raw_score'], $rawMax, $scoreMax);
        }
        unset($finding);

        return $result;
    }

    private function scaleScore(int $score, int $rawMax, int $scoreMax): int
    {
        return (int) round($score / $rawMax * $scoreMax);
    }
}
