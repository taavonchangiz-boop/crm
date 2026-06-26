<?php

namespace App\Models;

use App\Support\Roles;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'is_active'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Roles::ADMIN;
    }

    /** بررسی مجوز بر اساس نقش */
    public function hasPermission(string $permission): bool
    {
        return Roles::can($this->role ?? '', $permission);
    }

    public function roleLabel(): string
    {
        return Roles::labels()[$this->role] ?? $this->role;
    }
}
