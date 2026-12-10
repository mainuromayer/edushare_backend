<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResourceReport extends Model
{
    protected $fillable = [
        'resource_id',
        'resource_title',
        'reporter_id',
        'reporter_name',
        'reporter_role',
        'reason',
        'description',
        'status',
    ];

    public function resource(): BelongsTo
    {
        return $this->belongsTo(AcademicResource::class, 'resource_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
