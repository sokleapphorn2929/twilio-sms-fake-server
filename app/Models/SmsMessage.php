<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmsMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_sid',
        'sid',
        'to',
        'from',
        'messaging_service_sid',
        'body',
        'api_version',
        'direction',
        'status',
        'num_segments',
        'num_media',
        'price',
        'price_unit',
        'cost_usd',
        'error_code',
        'error_message',
        'status_callback',
        'content_sid',
        'media_urls',
        'date_sent',
    ];

    protected function casts(): array
    {
        return [
            'media_urls' => 'array',
            'error_code' => 'integer',
            'date_sent' => 'datetime',
            'cost_usd' => 'decimal:5',
        ];
    }

    /**
     * Return the cost charged for this message.
     *
     * Older messages may not have cost_usd stored, so fall back to the
     * configured per-segment price.
     */
    public function displayPrice(): float
    {
        if ($this->cost_usd !== null) {
            return (float) $this->cost_usd;
        }

        return (int) $this->num_segments * (float) config('twilio.cost_per_segment', 0.019);
    }
}
