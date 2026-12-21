<?php

namespace App\Models;

use App\Identity\AccessPolicy;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/** @property Carbon|null $expires_at */
#[Fillable(['name', 'email', 'password', 'active', 'person_id'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'session_version', 'theme'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    protected $attributes = ['active' => true, 'session_version' => 0];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
            'expires_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function enabled(): bool
    {
        return $this->active && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function allows(string $action, string $resource, ?int $id = null, ?int $companyId = null): bool
    {
        return app(AccessPolicy::class)->allows($this, $action, $resource, $id, $companyId);
    }
}
