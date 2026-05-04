<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Unit extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'slug_customized',
        'is_headquarters',
        'active',
        'deactivated_at',
        'slug_released_at',
        'trial_starts_at',
        'trial_ends_at',
        'trial_revoked_at',
        'trial_revoked_reason',
        'saas_upsell_steps',
    ];

    protected $casts = [
        'is_headquarters'     => 'boolean',
        'slug_customized'     => 'boolean',
        'active'              => 'boolean',
        'deactivated_at'      => 'datetime',
        'slug_released_at'    => 'datetime',
        'trial_starts_at'     => 'datetime',
        'trial_ends_at'       => 'datetime',
        'trial_revoked_at'    => 'datetime',
        'saas_upsell_steps'   => 'integer',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Conta MP especÃ­fica desta unidade. */
    public function mercadoPagoAccount(): HasOne
    {
        return $this->hasOne(MercadoPagoAccount::class)->whereNotNull('unit_id');
    }

    /** ConfiguraÃ§Ã£o SaaS especÃ­fica desta unidade. */
    public function saasSetting(): HasOne
    {
        return $this->hasOne(SaasSetting::class)->whereNotNull('unit_id');
    }

    // -------------------------------------------------------------------------
    // Trial
    // -------------------------------------------------------------------------

    public function getTrialEndsAtAttribute(): ?Carbon
    {
        $stored = $this->getAttributeFromArray('trial_ends_at');
        if ($stored !== null) {
            return $this->asDateTime($stored);
        }

        if (! $this->created_at) {
            return null;
        }

        return $this->created_at->copy()->addDays(Organization::TRIAL_PERIOD_DAYS);
    }

    public function isTrialExpired(?Carbon $reference = null): bool
    {
        if ($this->trial_revoked_at !== null || $this->deactivated_at !== null) {
            return true;
        }

        if (! $this->trial_ends_at) {
            return false;
        }

        $now = $reference ?? now();

        return $now->greaterThanOrEqualTo($this->trial_ends_at);
    }

    public function isTrialActive(?Carbon $reference = null): bool
    {
        return ! $this->isTrialExpired($reference);
    }

    public function trialRemainingSeconds(?Carbon $reference = null): int
    {
        if ($this->trial_revoked_at !== null || $this->deactivated_at !== null) {
            return 0;
        }

        if (! $this->trial_ends_at) {
            return 0;
        }

        $now = $reference ?? now();
        $diff = $now->diffInSeconds($this->trial_ends_at, false);

        return max(0, (int) $diff);
    }

    public function trialRemainingDays(?Carbon $reference = null): int
    {
        $seconds = $this->trialRemainingSeconds($reference);

        return $seconds <= 0 ? 0 : (int) ceil($seconds / 86400);
    }

    public function trialRemainingHours(?Carbon $reference = null): int
    {
        $seconds = $this->trialRemainingSeconds($reference);

        return $seconds <= 0 ? 0 : (int) floor(($seconds % 86400) / 3600);
    }

    public function revokeTrial(string $reason): void
    {
        $this->forceFill([
            'trial_revoked_at'     => now(),
            'trial_revoked_reason' => $reason,
            'trial_ends_at'        => now(),
        ])->save();
    }

    // -------------------------------------------------------------------------
    // ComissÃ£o / Plano SaaS
    // -------------------------------------------------------------------------

    public function upsellSteps(): int
    {
        $steps = (int) ($this->saas_upsell_steps ?? 0);

        return max(0, min(Organization::MAX_ACTIVE_COMBOS - Organization::POST_TRIAL_BASE_ACTIVE_COMBOS, $steps));
    }

    public function getEffectiveCommissionPercentage(?Carbon $reference = null): float
    {
        if ($this->isTrialActive($reference)) {
            return 0.0;
        }

        return Organization::POST_TRIAL_BASE_COMMISSION_PERCENTAGE + $this->upsellSteps();
    }

    public function getAllowedActiveCombos(?Carbon $reference = null): int
    {
        if ($this->isTrialActive($reference)) {
            return Organization::TRIAL_ACTIVE_COMBOS;
        }

        return min(Organization::MAX_ACTIVE_COMBOS, Organization::POST_TRIAL_BASE_ACTIVE_COMBOS + $this->upsellSteps());
    }

    public function canUnlockOneMoreComboSlot(): bool
    {
        return $this->upsellSteps() < (Organization::MAX_ACTIVE_COMBOS - Organization::POST_TRIAL_BASE_ACTIVE_COMBOS);
    }

    public function unlockOneMoreComboSlot(): void
    {
        if (! $this->canUnlockOneMoreComboSlot()) {
            return;
        }

        $this->forceFill(['saas_upsell_steps' => $this->upsellSteps() + 1])->save();
    }

    public function shouldKeepPlanOnReactivation(?Carbon $reference = null): bool
    {
        if (! $this->deactivated_at) {
            return true;
        }

        $now = $reference ?? now();

        return $this->deactivated_at->diffInDays($now, false) <= Organization::REACTIVATION_GRACE_DAYS;
    }

    public function resetToPostTrialBasePlan(): void
    {
        $this->forceFill([
            'saas_upsell_steps'    => 0,
            'trial_ends_at'        => now(),
            'trial_revoked_at'     => now(),
            'trial_revoked_reason' => 'reactivation_after_grace',
        ])->save();
    }

    // -------------------------------------------------------------------------
    // Mercado Pago (dÃ©lega para MercadoPagoAccount)
    // -------------------------------------------------------------------------

    public function isMercadoPagoConnected(): bool
    {
        return $this->mercadoPagoAccount?->isConnected() ?? false;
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
        return $query->where('slug', $slug);
    }

    public function scopeHeadquarters(Builder $query): Builder
    {
        return $query->where('is_headquarters', true);
    }
}
