<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostelApplicationPreference extends Model
{
    use HasFactory;

    protected $fillable = ['application_id', 'semester_year', 'bed_type', 'room_type', 'hostel_id', 'food_diet', 'mess_type', 'payable_amount'];

    protected function casts(): array
    {
        return ['payable_amount' => 'decimal:2'];
    }

    public function application(): BelongsTo { return $this->belongsTo(HostelApplication::class); }
    public function hostel(): BelongsTo { return $this->belongsTo(Hostel::class); }
}
