<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportMessage extends Model
{
    use HasFactory;

    protected $table = 'support_messages';

    protected $fillable = [
        'support_ticket_id',
        'user_id',
        'organization_id',
        'unit_id',
        'sender_type',   // 'store' | 'customer'
        'body',
        'attachments',
    ];

    protected $casts = [
        'attachments' => 'array', // sua coluna é JSON (CHECK json_valid)
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where('organization_id', $organizationId)
                     ->where('unit_id', $unitId);
    }
}
