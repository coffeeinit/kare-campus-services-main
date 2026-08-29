<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TransportApplication extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'booking_cycle_id', 'route_id', 'stop_id', 'reference', 'status', 'review_notes'];

    public function student(): BelongsTo { return $this->belongsTo(StudentProfile::class, 'student_id'); }
    public function bookingCycle(): BelongsTo { return $this->belongsTo(BookingCycle::class); }
    public function route(): BelongsTo { return $this->belongsTo(TransportRoute::class, 'route_id'); }
    public function stop(): BelongsTo { return $this->belongsTo(TransportStop::class, 'stop_id'); }
    public function booking(): HasOne { return $this->hasOne(TransportBooking::class, 'application_id'); }
    public function approvalActions(): HasMany { return $this->hasMany(TransportApprovalAction::class, 'application_id'); }
    public function feeSyncLog(): HasOne { return $this->hasOne(TransportFeeSyncLog::class, 'application_id'); }
    public function scopeActionable(Builder $query): Builder { return $query->whereIn('status', ['submitted', 'under_review', 'approved']); }
}
