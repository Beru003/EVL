<?php

namespace App\Services;

class SensitiveDataDetector
{
    /**
     * Detect structured data in a single page or slide.
     * Offsets are byte offsets in the original UTF-8 text.
     */
    public function detect(string $text): array
    {
        $patterns = [
            'email' => '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/',
            'credit_card' => '/(?<![\d+])(?:\d{4}[ -]\d{6}[ -]\d{5}|\d{4}(?:[ -]\d{4}){2,3}(?:[ -]\d{1,3})?|\d{13,19})(?!\d)/',
            'nik' => '/(?<!\d)[1-9]\d{15}(?!\d)/',
            'phone' => '/(?<![\d+])(?:\+62|62|0)8\d{8,11}(?!\d)/',
        ];
        $findings = [];
        $occupied = [];

        foreach ($patterns as $type => $pattern) {
            preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE);
            foreach ($matches[0] as [$value, $offset]) {
                if ($type === 'credit_card' && ! $this->isCard($value)) {
                    continue;
                }
                $end = $offset + strlen($value);
                if (array_filter($occupied, fn ($range) => $offset < $range[1] && $end > $range[0])) {
                    continue;
                }
                $normalized = $type === 'email'
                    ? strtolower($value)
                    : preg_replace('/\D/', '', $value);
                if ($type === 'phone' && str_starts_with($normalized, '0')) {
                    $normalized = '62'.substr($normalized, 1);
                }
                $findings[] = [
                    'type' => $type,
                    'offset' => $offset,
                    'length' => strlen($value),
                    'fingerprint' => hash('sha256', $normalized),
                    'masked' => $type === 'email' ? '***@***' : '****'.substr($normalized, -4),
                ];
                $occupied[] = [$offset, $end];
            }
        }

        usort($findings, fn ($a, $b) => $a['offset'] <=> $b['offset']);

        return $findings;
    }

    private function isCard(string $value): bool
    {
        $digits = preg_replace('/\D/', '', $value);
        if (strlen($digits) < 13 || strlen($digits) > 19 || preg_match('/^(\d)\1+$/', $digits)) {
            return false;
        }
        // Limit candidate issuer prefixes to reduce overlap with NIK.
        if (! preg_match('/^(?:[456]|3[47]|2[2-7])/', $digits)) {
            return false;
        }
        $sum = 0;
        $double = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $digit = (int) $digits[$i];
            if ($double) {
                $digit *= 2;
                $digit = $digit > 9 ? $digit - 9 : $digit;
            }
            $sum += $digit;
            $double = ! $double;
        }

        return $sum % 10 === 0;
    }
}
