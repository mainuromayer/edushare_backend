<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'action',
        'details',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, string $details, ?User $actor = null): self
    {
        $actor = $actor ?? auth()->user();

        return self::create([
            'user_id' => $actor?->id,
            'user_name' => $actor?->name ?? 'System',
            'user_role' => $actor?->user_type ?? ($actor?->is_admin ? 'admin' : 'system'),
            'action' => $action,
            'details' => $details,
            'ip_address' => request()?->ip() ?? '127.0.0.1',
        ]);
    }
}
