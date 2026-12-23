<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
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

    // Relasi ke kasus sengketa
    public function disputeCases(): HasMany
    {
        return $this->hasMany(DisputeCase::class, 'user_id');
    }

    // Relasi ke riwayat persetujuan
    public function approvalAudits(): HasMany
    {
        return $this->hasMany(ApprovalAudit::class, 'acted_by');
    }
}
