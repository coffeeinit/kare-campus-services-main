<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HallPricing extends Model
{
    use HasFactory;

    protected $table = 'hall_pricing';

    protected $fillable = ['hall_room_id', 'label', 'amount', 'billing_mode', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(HallRoom::class, 'hall_room_id');
    }
}
