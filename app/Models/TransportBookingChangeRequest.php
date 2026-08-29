<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportBookingChangeRequest extends Model
{
    use HasFactory;

    protected $fillable = ['booking_id', 'requested_by', 'old_route_id', 'old_stop_id', 'new_route_id', 'new_stop_id', 'reason', 'status', 'reviewed_by', 'reviewed_at', 'review_notes'];

    protected function casts(): array { return ['reviewed_at' => 'datetime']; }
    public function booking(): BelongsTo { return $this->belongsTo(TransportBooking::class, 'booking_id'); }
    public function requestedBy(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function reviewedBy(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function oldRoute(): BelongsTo { return $this->belongsTo(TransportRoute::class, 'old_route_id'); }
    public function oldStop(): BelongsTo { return $this->belongsTo(TransportStop::class, 'old_stop_id'); }
    public function newRoute(): BelongsTo { return $this->belongsTo(TransportRoute::class, 'new_route_id'); }
    public function newStop(): BelongsTo { return $this->belongsTo(TransportStop::class, 'new_stop_id'); }
}
