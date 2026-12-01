<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use InvalidArgumentException;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ACCOUNT_TYPE_PLATFORM = 'platform';
    public const ACCOUNT_TYPE_COMPANY = 'company';

    protected $fillable = [
        'name',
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

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function roles(): BelongsToMany
    {
        $scope = $this->account_type === self::ACCOUNT_TYPE_PLATFORM
            ? Role::SCOPE_PLATFORM
            : Role::SCOPE_COMPANY;

        return $this->belongsToMany(Role::class)
            ->withTimestamps()
            ->where('roles.scope', $scope);
    }

    public function assignRole(Role|string $role): void
    {
        if (is_string($role)) {
            $role = Role::where('name', $role)->firstOrFail();
        }

        $expectedScope = $this->account_type === self::ACCOUNT_TYPE_PLATFORM
            ? Role::SCOPE_PLATFORM
            : Role::SCOPE_COMPANY;

        if ($role->scope !== $expectedScope) {
            throw new InvalidArgumentException(
                'This role cannot be assigned to this account type.'
            );
        }

        $this->roles()->syncWithoutDetaching([$role->id]);
    }

    public function hasRole(string $role): bool
    {
        return $this->roles()
            ->where('roles.name', $role)
            ->exists();
    }

    public function hasAnyRole(array $roles): bool
    {
        return $this->roles()
            ->whereIn('roles.name', $roles)
            ->exists();
    }

    public function isPlatformAccount(): bool
    {
        return $this->account_type === self::ACCOUNT_TYPE_PLATFORM;
    }

    public function isCompanyAccount(): bool
    {
        return $this->account_type === self::ACCOUNT_TYPE_COMPANY;
    }
}