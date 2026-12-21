<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentEvaluation extends Model
{
    protected $fillable = ['uploaded_file_id', 'result'];

    protected function casts(): array
    {
        return ['result' => 'encrypted:array'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(UploadedDocument::class, 'uploaded_file_id');
    }
}
