<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class Organization extends Model
{
    // --- Constantes de trial/plano (mantidas aqui para referÃªncia em todo o sistema) ---
    public const TRIAL_PERIOD_DAYS = 30;

    public const REACTIVATION_GRACE_DAYS = 30;

    public const POST_TRIAL_BASE_COMMISSION_PERCENTAGE = 3.0;

    public const POST_TRIAL_BASE_ACTIVE_COMBOS = 4;

    public const TRIAL_ACTIVE_COMBOS = 10;

    public const MAX_ACTIVE_COMBOS = 10;

    // --- Constantes MP (backward compat) ---
    public const MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION = MercadoPagoAccount::MODE_ORGANIZATION;

    public const MERCADO_PAGO_RECEIVING_MODE_UNIT = MercadoPagoAccount::MODE_UNIT;

    protected $fillable = [
        'name',
        'owner_user_id',
        'active',
        'deactivated_at',
    ];

    protected $casts = [
        'active'         => 'boolean',
        'deactivated_at' => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    /** Conta MP no nÃ­vel da organizaÃ§Ã£o (unit_id = null). */
    public function mercadoPagoAccount(): HasOne
    {
        return $this->hasOne(MercadoPagoAccount::class)->whereNull('unit_id');
    }

    /** ConfiguraÃ§Ã£o SaaS no nÃ­vel da organizaÃ§Ã£o (unit_id = null). */
    public function saasSetting(): HasOne
    {
        return $this->hasOne(SaasSetting::class)->whereNull('unit_id');
    }

    // -------------------------------------------------------------------------
    // Helpers de negÃ³cio
    // -------------------------------------------------------------------------

    public function headquarters(): Unit
    {
        return $this->units()->where('is_headquarters', true)->firstOrFail();
    }

    public function hasRegisteredBranches(): bool
    {
        if ($this->relationLoaded('units')) {
            return $this->units->contains(fn(Unit $unit): bool => ! $unit->is_headquarters);
        }

        return $this->units()->where('is_headquarters', false)->exists();
    }

    // -------------------------------------------------------------------------
    // Mercado Pago (delegam para MercadoPagoAccount)
    // -------------------------------------------------------------------------

    public function isMercadoPagoConnected(): bool
    {
        return $this->mercadoPagoAccount?->isConnected() ?? false;
    }

    public function usesOrganizationMercadoPagoAccount(): bool
    {
        $account = $this->relationLoaded('mercadoPagoAccount')
            ? $this->mercadoPagoAccount
            : $this->mercadoPagoAccount()->first();

        // Sem registro = padrÃ£o organizaÃ§Ã£o
        return ! $account || $account->usesOrgMode();
    }

    public function usesUnitMercadoPagoAccounts(): bool
    {
        return ! $this->usesOrganizationMercadoPagoAccount();
    }

    public function canChangeMercadoPagoReceivingModeTo(string $mode): bool
    {
        $account = $this->mercadoPagoAccount()->first();
        $currentMode = $account?->receiving_mode ?? MercadoPagoAccount::MODE_ORGANIZATION;

        if ($mode === $currentMode) {
            return true;
        }

        if ($currentMode === MercadoPagoAccount::MODE_UNIT && $this->hasRegisteredBranches()) {
            return false;
        }

        return in_array($mode, [
            MercadoPagoAccount::MODE_ORGANIZATION,
            MercadoPagoAccount::MODE_UNIT,
        ], true);
    }

    public function getMercadoPagoReceivingModeLabelAttribute(): string
    {
        $account = $this->mercadoPagoAccount()->first();

        return $account?->receiving_mode_label ?? 'Reter faturamento na organizaÃ§Ã£o';
    }

    // -------------------------------------------------------------------------
    // Helpers de plano SaaS / reativação
    // -------------------------------------------------------------------------

    public function shouldKeepPlanOnReactivation(): bool
    {
        if (! $this->deactivated_at) {
            return false;
        }

        return $this->deactivated_at->diffInDays(now()) <= self::REACTIVATION_GRACE_DAYS;
    }

    public function resetToPostTrialBasePlan(): void
    {
        Unit::query()
            ->where('organization_id', $this->id)
            ->update([
                'saas_upsell_steps'    => 0,
                'trial_ends_at'        => now(),
                'trial_revoked_at'     => now(),
                'trial_revoked_reason' => 'reactivation_after_grace',
            ]);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeBySlug(Builder $query, string $slug): Builder
    {
        if (! Schema::hasColumn($this->getTable(), 'slug')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('slug', $slug);
    }
}
