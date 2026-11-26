<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, HasName
{
    use HasApiTokens, HasFactory, SoftDeletes, Notifiable;

    protected $attributes = ['account_status' => 'active', 'app_role' => 'recipient'];

    protected $fillable = [
        'email',
        'password',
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

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class, 'user_id');
    }

    public function identityDocument(): HasOne
    {
        return $this->hasOne(IdentityDocument::class, 'user_id');
    }

    public function adminNotificationPreference(): HasOne
    {
        return $this->hasOne(AdminNotificationPreference::class);
    }

    public function isDonor(): bool
    {
        return $this->app_role === 'donor'
            && $this->account_status === 'active'
            && DonorApplication::where('user_id', $this->id)
                ->where('status', 'approved')
                ->exists();
    }

    public function getNameAttribute(): string
    {
        return $this->profile?->full_name ?? $this->email;
    }

    // --- Filament ---
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->staff_role === 'super_admin'
            && $this->account_status === 'active'
            && $this->deleted_at === null;
    }

    public function getFilamentName(): string
    {
        return $this->profile?->full_name ?? $this->email;
    }
}
