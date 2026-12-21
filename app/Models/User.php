<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_TEKNIS = 'teknis';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'technical_group_id',
        'unit_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'role' => 'string',
        ];
    }

    public function technicalGroup(): BelongsTo
    {
        return $this->belongsTo(TechnicalGroup::class, 'technical_group_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isUnitLevel(): bool
    {
        return ! $this->isSuperadmin() && $this->unit_id !== null;
    }

    public function allowedUnits(): Collection
    {
        if ($this->isSuperadmin()) {
            return Unit::all();
        }

        if ($this->unit_id !== null) {
            return $this->unit ? collect([$this->unit]) : collect();
        }

        return Unit::whereIn('kategori', $this->allowedUnitCategories()->all())->get();
    }

    public function allowedUnitCategories(): Collection
    {
        if ($this->isSuperadmin()) {
            return collect(Unit::KATEGORI);
        }

        if ($this->unit_id !== null) {
            return $this->unit ? collect([$this->unit->kategori]) : collect();
        }

        return $this->technicalGroup?->allowedUnitCategories() ?? collect();
    }
}
