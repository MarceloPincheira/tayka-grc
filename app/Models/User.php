<?php

namespace App\Models;

use App\Identity\Policies\AccessPolicy;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/** @property Carbon|null $expires_at */
#[Fillable(['name', 'email', 'password', 'active', 'person_id'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'session_version', 'theme'])]
class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    // Passport identifica al mismo usuario. Los roles de negocio pertenecen siempre al guard web.
    protected string $guard_name = 'web';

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

    public function allows(string $action, string $resource, ?int $id = null, ?int $companyId = null, ?string $operation = null): bool
    {
        return app(AccessPolicy::class)->allows($this, $action, $resource, $id, $companyId, $operation);
    }
}
