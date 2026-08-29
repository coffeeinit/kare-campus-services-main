<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportRegistrationConfig extends Model
{
    use HasFactory;

    protected $fillable = ['booking_cycle_id', 'is_enabled', 'allow_online_payment', 'allow_offline_payment', 'max_changes', 'eligibility_rules'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'allow_online_payment' => 'boolean', 'allow_offline_payment' => 'boolean', 'eligibility_rules' => 'array'];
    }

    public function bookingCycle(): BelongsTo
    {
        return $this->belongsTo(BookingCycle::class);
    }
}
