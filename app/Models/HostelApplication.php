<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HostelApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'booking_cycle_id',
        'reference',
        'preference',
        'status',
        'review_notes',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }

    public function bookingCycle(): BelongsTo
    {
        return $this->belongsTo(BookingCycle::class);
    }

    public function preferenceDetails(): HasOne
    {
        return $this->hasOne(HostelApplicationPreference::class, 'application_id');
    }

    public function allocation(): HasOne
    {
        return $this->hasOne(HostelAllocation::class, 'application_id');
    }

    public function scopeActionable(Builder $query): Builder
    {
        return $query->whereIn('status', ['submitted', 'under_review', 'approved']);
    }
}
