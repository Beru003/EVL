<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminActivityLog extends Model
{
    protected $fillable = ['actor_id', 'action', 'subject', 'changes'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }
}
