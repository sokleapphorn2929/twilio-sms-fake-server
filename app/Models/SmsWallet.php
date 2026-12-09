<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsWallet extends Model
{
    protected $fillable = ['balance_usd', 'total_segments_sent', 'cost_incurred_usd'];

    protected $attributes = [
        'balance_usd' => 142.50,
        'total_segments_sent' => 2840,
        'cost_incurred_usd' => 56.80,
    ];

    protected function casts(): array
    {
        return [
            'balance_usd' => 'decimal:5',
            'cost_incurred_usd' => 'decimal:5',
            'total_segments_sent' => 'integer',
        ];
    }
}
