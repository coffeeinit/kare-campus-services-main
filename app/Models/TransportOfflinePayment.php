<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportOfflinePayment extends Model
{
    use HasFactory;

    protected $fillable = ['application_id', 'student_id', 'amount', 'reference', 'proof_path', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array { return ['amount' => 'decimal:2', 'reviewed_at' => 'datetime']; }
    public function application(): BelongsTo { return $this->belongsTo(TransportApplication::class, 'application_id'); }
    public function student(): BelongsTo { return $this->belongsTo(StudentProfile::class, 'student_id'); }
    public function reviewedBy(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
