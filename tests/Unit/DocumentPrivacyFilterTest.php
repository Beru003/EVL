<?php

namespace Tests\Unit;

use App\Services\DocumentPrivacyFilter;
use Tests\TestCase;

class DocumentPrivacyFilterTest extends TestCase
{
    public function test_detected_values_are_fully_redacted(): void
    {
        $text = 'NIK 3201012301010001 email demo@example.com HP 081234567890 kartu 4111 1111 1111 1111';
        $redacted = app(DocumentPrivacyFilter::class)->redact($text);
        foreach (['3201012301010001', 'demo@example.com', '081234567890', '4111 1111 1111 1111'] as $value) {
            $this->assertStringNotContainsString($value, $redacted);
        }
        $this->assertStringContainsString('[NIK DIHAPUS]', $redacted);
    }
}
