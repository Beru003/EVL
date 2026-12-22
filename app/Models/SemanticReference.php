<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SemanticReference extends Model
{
    protected $fillable = ['risk_code', 'text', 'is_active', 'embedding', 'embedding_model'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'embedding' => 'array'];
    }

    public function riskParameter(): BelongsTo
    {
        return $this->belongsTo(RiskParameter::class, 'risk_code', 'code');
    }
}
