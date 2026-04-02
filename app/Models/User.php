<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_DIRECTOR = 'director';
    public const ROLE_RECEPTIONIST = 'receptionist';
    public const ROLE_MECHANIC = 'mechanic';

    public const ROLES = [
        self::ROLE_DIRECTOR,
        self::ROLE_RECEPTIONIST,
        self::ROLE_MECHANIC,
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'password',
        'is_active',
        'last_login_at',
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
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'role' => $this->role,
            'email' => $this->email,
        ];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'assigned_mechanic_id');
    }

    public function openedWorkOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'opened_by_id');
    }

    public function assignedWorkOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'assigned_mechanic_id');
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class, 'mechanic_id');
    }

    public function issuedReceipts(): HasMany
    {
        return $this->hasMany(Receipt::class, 'released_by_id');
    }
}
