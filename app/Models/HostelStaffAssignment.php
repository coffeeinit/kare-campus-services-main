<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostelStaffAssignment extends Model
{
    use HasFactory;
    protected $fillable = ['hostel_id', 'staff_id', 'assignment_type', 'room_scope', 'starts_on', 'ends_on', 'is_active'];
    protected function casts(): array { return ['starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean']; }
    public function hostel(): BelongsTo { return $this->belongsTo(Hostel::class); }
    public function staff(): BelongsTo { return $this->belongsTo(User::class, 'staff_id'); }
}
