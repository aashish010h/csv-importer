<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Import extends Model
{
    protected $fillable = [
        'user_id',
        'original_name',
        'path',
        'status',
        'total_rows',
        'processed_rows',
        'failed_rows',
        'error_message',
        'row_errors',
    ];

    protected $casts = ['row_errors' => 'array'];
}
