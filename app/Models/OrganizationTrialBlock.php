<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationTrialBlock extends Model
{
    protected $fillable = [
        'organization_id',
        'unit_id',
        'first_user_cpf_cnpj',
        'first_user_email',
        'cep',
        'logradouro',
        'numero',
        'bairro',
        'cidade',
        'estado',
        'latitude',
        'longitude',
        'reason',
        'blocked_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'blocked_at' => 'datetime',
    ];
}
