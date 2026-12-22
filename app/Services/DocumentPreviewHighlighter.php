<?php

namespace App\Services;

class DocumentPreviewHighlighter
{
    public function __construct(private SensitiveDataDetector $detector) {}

    public function build(array $pages, array $highlights, array $types): array
    {
        $preview = [];
        foreach ($pages as $page => $text) {
            $matches = $this->detector->detect($text);
            $ranges = $highlights[$page] ?? [];
            if ($matches === [] && $ranges === []) {
                continue;
            }
            $segments = [];
            $cursor = 0;
            $length = strlen($text);
            $boundaries = [0, $length];
            foreach (array_merge($matches, $ranges) as $range) {
                $boundaries[] = $range['offset'];
                $boundaries[] = $range['offset'] + $range['length'];
            }
            sort($boundaries);
            $byOffset = array_column($matches, null, 'offset');
            $boundaryIndex = 0;
            $rangeIndex = 0;
            while ($cursor < $length) {
                if (isset($byOffset[$cursor])) {
                    $match = $byOffset[$cursor];
                    $segments[] = isset($types[$match['type']])
                        ? ['text' => $match['masked'], 'type' => $match['type']]
                        : ['text' => $match['masked']];
                    $cursor += $match['length'];

                    continue;
                }
                while (isset($boundaries[$boundaryIndex]) && $boundaries[$boundaryIndex] <= $cursor) {
                    $boundaryIndex++;
                }
                $next = $boundaries[$boundaryIndex] ?? $length;
                $segment = ['text' => substr($text, $cursor, $next - $cursor)];
                while (isset($ranges[$rangeIndex]) && $ranges[$rangeIndex]['offset'] + $ranges[$rangeIndex]['length'] <= $cursor) {
                    $rangeIndex++;
                }
                if (isset($ranges[$rangeIndex])) {
                    $range = $ranges[$rangeIndex];
                    if ($cursor >= $range['offset'] && $cursor < $range['offset'] + $range['length']) {
                        $segment['type'] = $range['type'];
                    }
                }
                $segments[] = $segment;
                $cursor = $next;
            }
            $preview[$page] = $segments;
        }

        return $preview;
    }
}
