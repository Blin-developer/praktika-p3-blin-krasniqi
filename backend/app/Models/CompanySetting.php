<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_name',
        'business_id',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'currency',
        'default_tax_rate',
        'quotation_prefix',
        'invoice_prefix',
        'logo_path',
    ];

    protected function casts(): array
    {
        return [
            'default_tax_rate' => 'decimal:2',
        ];
    }
}
