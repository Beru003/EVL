<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UploadedDocument extends Model
{
    protected $table = 'uploaded_files';

    protected $fillable = [
        'user_id',
        'session_token',
        'original_name',
        'path',
        'extension',
        'mime_type',
        'size',
    ];

    public function evaluation(): HasOne
    {
        return $this->hasOne(DocumentEvaluation::class, 'uploaded_file_id');
    }
}
