<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ActivationStatus;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'username',
    'name',
    'email',
    'class_name',
    'password',
    'activation_status',
    'activated_at',
    'activated_by',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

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
            'activation_status' => ActivationStatus::class,
            'activated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function activator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'activated_by');
    }

    /**
     * @return HasMany<Aspiration, $this>
     */
    public function aspirations(): HasMany
    {
        return $this->hasMany(Aspiration::class);
    }

    /**
     * @return HasMany<Aspiration, $this>
     */
    public function decidedAspirations(): HasMany
    {
        return $this->hasMany(Aspiration::class, 'decided_by');
    }

    public function primaryRole(): ?Role
    {
        $roleNames = $this->getRoleNames();

        foreach (Role::cases() as $role) {
            if ($roleNames->contains($role->value)) {
                return $role;
            }
        }

        return null;
    }

    public function homeRoute(): string
    {
        return $this->primaryRole()?->homeRoute() ?? 'login';
    }
}
