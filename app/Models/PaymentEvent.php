<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentEvent extends Model
{
    use HasFactory;

    protected $fillable = ['payment_intent_id', 'gateway_event_id', 'event_type', 'status', 'amount', 'payload', 'received_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'payload' => 'array', 'received_at' => 'datetime'];
    }

    public function paymentIntent(): BelongsTo { return $this->belongsTo(PaymentIntent::class); }
}
