<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPageContent extends Model
{
    protected $fillable = ['section', 'data'];

    protected $casts = [
        'data' => 'array',
    ];

    public static function getSection(string $section, array $defaults = []): array
    {
        $record = self::where('section', $section)->first();
        return array_merge($defaults, $record?->data ?? []);
    }
}
