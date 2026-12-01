<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    public const SCOPE_PLATFORM = 'platform';
    public const SCOPE_COMPANY = 'company';

    protected $fillable = [
        'name',
        'description',
        'scope',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withTimestamps();
    }

    public function scopePlatform($query)
    {
        return $query->where('scope', self::SCOPE_PLATFORM);
    }

    public function scopeCompany($query)
    {
        return $query->where('scope', self::SCOPE_COMPANY);
    }
}