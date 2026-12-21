<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentEvaluation extends Model
{
    protected $fillable = ['uploaded_file_id', 'result'];

    protected function casts(): array
    {
        return ['result' => 'encrypted:array'];
    }
}
