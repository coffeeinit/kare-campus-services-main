<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PaymentIntent extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'academic_period_id', 'reference', 'amount', 'currency', 'purpose_type', 'purpose_id', 'status', 'gateway', 'expires_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'expires_at' => 'datetime'];
    }

    public function student(): BelongsTo { return $this->belongsTo(StudentProfile::class, 'student_id'); }
    public function events(): HasMany { return $this->hasMany(PaymentEvent::class); }
    public function receipt(): HasOne { return $this->hasOne(Receipt::class); }
}
