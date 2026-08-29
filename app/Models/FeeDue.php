<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeDue extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'fee_head_id', 'academic_period_id', 'amount_due', 'amount_paid', 'status', 'due_on', 'source_type', 'source_id', 'metadata'];

    protected function casts(): array { return ['amount_due' => 'decimal:2', 'amount_paid' => 'decimal:2', 'due_on' => 'date', 'metadata' => 'array']; }
    public function student(): BelongsTo { return $this->belongsTo(StudentProfile::class, 'student_id'); }
    public function feeHead(): BelongsTo { return $this->belongsTo(FeeHead::class); }
    public function academicPeriod(): BelongsTo { return $this->belongsTo(AcademicPeriod::class); }
}
