<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DefaultLabel extends Model
{
    protected $table = 'default_labels';

    protected $guarded = ['*'];

    protected $casts = [
        'config_snapshot' => 'array',
    ];
}
