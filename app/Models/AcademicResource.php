<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicResource extends Model
{
    protected $fillable = [
        'title',
        'description',
        'faculty_id',
        'department_id',
        'course_id',
        'course_code',
        'course_name',
        'semester',
        'topic',
        'resource_type',
        'visibility',
        'file_url',
        'file_name',
        'file_size',
        'duration',
        'preview_content',
        'slide_count',
        'tags',
        'views_count',
        'downloads_count',
        'is_archived',
    ];

    protected $casts = [
        'tags' => 'array',
        'is_archived' => 'boolean',
        'views_count' => 'integer',
        'downloads_count' => 'integer',
        'slide_count' => 'integer',
    ];

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(User::class, 'faculty_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function accessRequests(): HasMany
    {
        return $this->hasMany(AccessRequest::class, 'resource_id');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(ResourcePermission::class, 'resource_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ResourceReport::class, 'resource_id');
    }
}
