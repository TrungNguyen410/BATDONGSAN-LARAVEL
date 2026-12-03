<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasUuids;
    use Notifiable;

    public const UPDATED_AT = null;

    protected $authPasswordName = 'password_hash';

    protected $fillable = [
        'username',
        'password_hash',
        'full_name',
        'phone',
        'email',
        'role',
        'status',
        'avatar_url',
        'facebook_url',
        'tiktok_url',
        'password_changed_at',
    ];

    protected $hidden = [
        'password_hash',
        'phone_normalized',
    ];

    protected $attributes = [
        'status' => 'ACTIVE',
    ];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'created_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'broker_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::ACTIVE;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isBroker(): bool
    {
        return $this->role === UserRole::BROKER;
    }

    /** Session auth has no remember-me column; keep Laravel from trying to write one. */
    public function getRememberTokenName(): string
    {
        return '';
    }
}
