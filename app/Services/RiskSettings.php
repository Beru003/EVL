<?php

namespace App\Services;

use App\Models\RiskParameter;
use RuntimeException;

class RiskSettings
{
    public function types(): array
    {
        $parameters = RiskParameter::all()->keyBy('code');
        $types = [];
        foreach (config('evaluasi.types') as $code => $default) {
            $parameter = $parameters->get($code);
            if (! $parameter) {
                throw new RuntimeException('Parameter risiko belum lengkap. Jalankan migrasi EVL.');
            }
            if ($parameter->is_active) {
                $types[$code] = ['label' => $parameter->label, 'impact' => $parameter->impact];
            }
        }

        return $types;
    }
}
