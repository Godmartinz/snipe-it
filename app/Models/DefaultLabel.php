<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @mixin IdeHelperDefaultLabel
 */
class DefaultLabel extends Model
{
    protected $table = 'default_labels';

    protected $fillable = [
        'id',
        'name',
        'brand',
        'type',
        'config_snapshot',
    ];

    protected $casts = [
        'config_snapshot' => 'array',
    ];
}
