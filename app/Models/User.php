<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    public const ROLE_CLIENTE      = 'cliente';
    public const ROLE_ADM          = 'adm';
    public const ROLE_GERENTE      = 'gerente';
    public const ROLE_PRODUCAO     = 'producao';
    public const ROLE_DESENVOLVEDOR = 'desenvolvedor';

    protected $fillable = [
        'name',
        'email',
        'cpf_cnpj',
        'password',
        'active',
        'deactivated_at',
        'must_change_password',
        'role',
        'is_owner',
        'organization_id',
        'unit_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'active' => 'boolean',
        'deactivated_at' => 'datetime',
        'must_change_password' => 'boolean',
        'is_owner' => 'boolean',
    ];

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        return in_array($this->role, $roles, true);
    }

    // relações úteis
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // Scopes
    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }
}
