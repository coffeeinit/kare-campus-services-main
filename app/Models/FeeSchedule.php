<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeSchedule extends Model
{
    use HasFactory;

    protected $fillable = ['fee_head_id', 'academic_period_id', 'institution_id', 'programme_id', 'amount', 'currency', 'is_active'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'is_active' => 'boolean']; }
    public function feeHead(): BelongsTo { return $this->belongsTo(FeeHead::class); }
    public function academicPeriod(): BelongsTo { return $this->belongsTo(AcademicPeriod::class); }
}
