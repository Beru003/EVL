<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskParameter extends Model
{
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['code', 'label', 'impact', 'is_active'];

    protected function casts(): array
    {
        return ['impact' => 'integer', 'is_active' => 'boolean'];
    }
}
