<?php

namespace App\Services;

use RuntimeException;

class DocumentRiskEvaluator
{
    public function __construct(private SensitiveDataDetector $detector) {}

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

        $types = config('evaluasi.types');
        $unique = [];
        $locations = [];
        $preview = [];
        foreach ($pages as $number => $text) {
            $matches = $this->detector->detect($text);
            $segments = [];
            $cursor = 0;
            foreach ($matches as $match) {
                $type = $match['type'];
                if (! isset($types[$type])) {
                    continue;
                }
                $unique[$type][$match['fingerprint']] = true;
                $locations[$type][$number] = true;
                if ($match['offset'] > $cursor) {
                    $segments[] = ['text' => substr($text, $cursor, $match['offset'] - $cursor)];
                }
                $segments[] = ['text' => $match['masked'], 'type' => $type];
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
        $score = 0;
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
            $score = max($score, $typeScore);
            $findings[] = [
                'type' => $type,
                'label' => $rule['label'],
                'unique_count' => $count,
                'pages' => array_keys($locations[$type]),
                'impact' => $impact,
                'score' => $typeScore,
            ];
        }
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
}
