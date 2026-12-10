<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingCarouselSlide extends Model
{
    protected $fillable = [
        'badge',
        'title',
        'subtitle',
        'image',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}
