<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'organization_id',
        'unit_id',
        'user_id',
        'status',
        'fulfillment_status',
        'total',
        'pix_txid',
        'pix_payload',
        'mercado_pago_payment_id',
        'payment_method',
        'payment_status',
        'payment_confirmed_at',
        'customer_name',
        'customer_email',
        'customer_phone',
        'delivery_address_id',
        'delivery_snapshot',
        'tracking_code',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'delivery_snapshot' => 'array',
        'payment_confirmed_at' => 'datetime',
    ];

    // Se você quiser que o label apareça também em toArray()/JSON, deixe 'status_label' aqui:
    protected $appends = ['status_label'];

    // --- Relacionamentos ---
    public function tickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    // --- Scopes ---
    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where('organization_id', $organizationId)
                     ->where('unit_id', $unitId);
    }

    // --- Helpers ---
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    // Label PT-BR do PAGAMENTO
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending'   => 'Pendente',
            'paid'      => 'Pago',
            'cancelled' => 'Cancelado',
            default     => ucfirst((string) $this->status),
        };
    }

    // Label do RASTREIO
    public function getFulfillmentStatusLabelAttribute(): string
    {
        return match ($this->fulfillment_status) {
            'separacao'     => 'Separação',
            'em_transito'   => 'Em trânsito',
            'rota_entrega'  => 'Rota de entrega',
            'entregue'      => 'Entregue',
            'problema'      => 'Ocorrência',
            'cancelado'     => 'Cancelado',
            default         => 'Aguardando',
        };
    }

    // Classe visual (badge) do RASTREIO
    public function getFulfillmentBadgeClassAttribute(): string
    {
        return match ($this->fulfillment_status) {
            'separacao'     => 'bg-amber-100 text-amber-800',
            'em_transito'   => 'bg-blue-100 text-blue-800',
            'rota_entrega'  => 'bg-indigo-100 text-indigo-800',
            'entregue'      => 'bg-green-100 text-green-800',
            'problema'      => 'bg-red-100 text-red-800',
            'cancelado'     => 'bg-gray-200 text-gray-700',
            default         => 'bg-gray-100 text-gray-800',
        };
    }
}
