<?php

namespace App\Models;

use App\Models\SocialMedia;
use Spatie\Permission\Traits\HasRoles;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected $fillable = [
        'user_type',
        'department_id',
        'designation',
        'student_id',
        'semester',
        'avatar',
        'name',
        'email',
        'email_verified_at',
        'phone',
        'password',
        'description',
        'bio',
        'street_address',
        'country',
        'city',
        'zip_code',
        'otp',
        'otp_created_at',
        'otp_expires_at',
        'status',
        'is_admin',
        'is_verified',
    ];

    protected $casts = [
        'user_type' => 'string',
        'otp_created_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'is_admin' => 'boolean',
        'is_verified' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function academicResources()
    {
        return $this->hasMany(AcademicResource::class, 'faculty_id');
    }

    public function firebaseTokens()
    {
        return $this->hasMany(FirebaseTokens::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }


    public function socialMedia()
    {
        return $this->hasMany(SocialMedia::class);
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    public function getAvatarAttribute($value): string|null
    {
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }
        if (request()->is('api/*') && !empty($value)) {
            return url($value);
        }
        return $value;
    }
}