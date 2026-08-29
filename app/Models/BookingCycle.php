<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingCycle extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_period_id',
        'service_type',
        'name',
        'opens_at',
        'closes_at',
        'status',
        'eligibility_rules',
        'enforce_single_service_choice',
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'eligibility_rules' => 'array',
            'enforce_single_service_choice' => 'boolean',
        ];
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    public function hostelApplications(): HasMany
    {
        return $this->hasMany(HostelApplication::class);
    }

    public function transportApplications(): HasMany
    {
        return $this->hasMany(TransportApplication::class);
    }

    public function transportRegistrationConfig(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TransportRegistrationConfig::class);
    }

    public function scopeHostel(Builder $query): Builder
    {
        return $query->where('service_type', 'hostel');
    }

    public function scopeTransport(Builder $query): Builder
    {
        return $query->where('service_type', 'transport');
    }

    public function isOpen(): bool
    {
        return in_array($this->service_type, ['hostel', 'transport'], true)
            && $this->status === 'open'
            && now()->between($this->opens_at, $this->closes_at);
    }
}
