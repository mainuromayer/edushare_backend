<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessRequest extends Model
{
    protected $fillable = [
        'resource_id',
        'student_id',
        'faculty_id',
        'status',
        'reason',
        'feedback',
        'requested_at',
        'reviewed_at',
        'expires_at',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'expires_at' => 'date',
    ];

    public function resource(): BelongsTo
    {
        return $this->belongsTo(AcademicResource::class, 'resource_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(User::class, 'faculty_id');
    }
}
