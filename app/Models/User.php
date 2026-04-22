<?php

namespace App\Models;

// app/Models/User.php

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(Signature::class);
    }

    public function defaultSignature(): HasOne
    {
        return $this->hasOne(Signature::class)->where('is_default', true)->where('is_active', true);
    }

    public function generatedLetters(): HasMany
    {
        return $this->hasMany(Letter::class, 'generated_by');
    }

    public function createdTemplates(): HasMany
    {
        return $this->hasMany(LetterTemplate::class, 'created_by');
    }

    // ─── Helpers ─────────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isHrManager(): bool
    {
        return $this->hasRole('hr_manager');
    }

    public function isHrStaff(): bool
    {
        return $this->hasRole('hr_staff');
    }

    public function isEmployee(): bool
    {
        return $this->hasRole('employee');
    }

    public function canManageUsers(): bool
    {
        return $this->hasPermissionTo('manage_users');
    }

    public function canManageTemplates(): bool
    {
        return $this->hasPermissionTo('manage_templates');
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }
        // Gravatar fallback
        return 'https://www.gravatar.com/avatar/' . md5(strtolower($this->email)) . '?s=80&d=mp';
    }
}