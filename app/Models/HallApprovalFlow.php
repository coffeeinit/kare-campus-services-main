<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HallApprovalFlow extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'event_type', 'steps', 'is_active'];

    protected function casts(): array
    {
        return ['steps' => 'array', 'is_active' => 'boolean'];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(HallBooking::class, 'approval_flow_id');
    }
}
