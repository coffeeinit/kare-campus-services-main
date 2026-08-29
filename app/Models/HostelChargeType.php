<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostelChargeType extends Model
{
    use HasFactory;
    protected $fillable = ['hostel_id', 'code', 'name', 'category', 'room_type', 'bed_type', 'amount', 'one_semester', 'is_active'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'one_semester' => 'boolean', 'is_active' => 'boolean']; }
    public function hostel(): BelongsTo { return $this->belongsTo(Hostel::class); }
}
