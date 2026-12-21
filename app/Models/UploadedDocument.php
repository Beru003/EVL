<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
