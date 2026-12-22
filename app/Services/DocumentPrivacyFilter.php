<?php

namespace App\Services;

class DocumentPrivacyFilter
{
    public function __construct(private SensitiveDataDetector $detector) {}

    /**
     * Remove values detected by the structured-data rules before API submission.
     * Unrecognized sensitive content may still remain in the text.
     */
    public function redact(string $text): string
    {
        $matches = $this->detector->detect($text);
        foreach (array_reverse($matches) as $match) {
            $text = substr_replace($text, '['.strtoupper($match['type']).' DIHAPUS]', $match['offset'], $match['length']);
        }

        return $text;
    }
}
