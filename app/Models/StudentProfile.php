<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentProfile extends Model
{
    protected $fillable = [
        'person_id',
        'institution_id',
        'programme_id',
        'register_number',
        'admission_number',
        'joining_year',
        'current_year',
        'status',
    ];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function hostelApplications(): HasMany
    {
        return $this->hasMany(HostelApplication::class, 'student_id');
    }

    public function currentHostelApplication(): HasMany
    {
        return $this->hostelApplications()->whereIn('status', ['submitted', 'under_review', 'approved']);
    }

    public function transportApplications(): HasMany
    {
        return $this->hasMany(TransportApplication::class, 'student_id');
    }

    public function transportMedia(): HasMany
    {
        return $this->hasMany(TransportMedia::class, 'student_id');
    }

    public function currentTransportApplications(): HasMany
    {
        return $this->transportApplications()->whereIn('status', ['submitted', 'under_review', 'approved']);
    }
}
