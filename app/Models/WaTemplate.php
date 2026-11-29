<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Template pesan WhatsApp. `name` = "kirim sebagai" (mis. Pengantin, Orang Tua Sasqia).
 */
class WaTemplate extends Model
{
    protected $fillable = [
        'name',
        'body',
        'sort_order',
    ];

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
