<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'organization_id',
        'unit_id',
        'mercado_pago_payment_id',
        'payment_method',
        'status',
        'amount',
        'platform_fee',
        'mercado_pago_fee',
        'seller_net_amount',
        'payout_recipient_type',
        'payout_recipient_id',
        'payout_recipient_name',
        'metadata',
        'confirmed_at',
        'refunded_at',
        'refund_id',
        'notes',
    ];

    protected $casts = [
        'amount' => 'float',
        'platform_fee' => 'float',
        'mercado_pago_fee' => 'float',
        'seller_net_amount' => 'float',
        'metadata' => 'array',
        'confirmed_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    // Relações
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    // Scopes
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeByMercadoPago($query, string $paymentId)
    {
        return $query->where('mercado_pago_payment_id', $paymentId);
    }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }

    // Métodos úteis
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRefunded(): bool
    {
        return $this->status === 'refunded';
    }

    public function markAsApproved(): void
    {
        $this->update([
            'status' => 'approved',
            'confirmed_at' => now(),
        ]);
    }

    public function markAsRefunded(string $refundId): void
    {
        $this->update([
            'status' => 'refunded',
            'refund_id' => $refundId,
            'refunded_at' => now(),
        ]);
    }
}
