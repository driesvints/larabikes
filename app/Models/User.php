<?php

namespace App\Models;

use App\Actions\Photos;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

#[Fillable(['name', 'username', 'email', 'password', 'description', 'website', 'avatar', 'banner'])]
#[Hidden(['password', 'remember_token', 'email', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_last_step'])]
class User extends Authenticatable implements MustVerifyEmail, OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public function needsEmailVerification(): bool
    {
        return config('auth.email_verification') && ! $this->hasVerifiedEmail();
    }

    public function bikes(): HasMany
    {
        return $this->hasMany(Bike::class);
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar ? Photos::url($this->avatar) : null;
    }

    public function bannerUrl(): ?string
    {
        return $this->banner ? Photos::url($this->banner) : null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }
}
