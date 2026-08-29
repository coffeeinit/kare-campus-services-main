<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeRefund extends Model
{
    use HasFactory;
    protected $fillable = ['payment_intent_id', 'student_id', 'amount', 'reason', 'status', 'gateway_reference', 'requested_by', 'reviewed_by', 'reviewed_at'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'reviewed_at' => 'datetime']; }
    public function paymentIntent(): BelongsTo { return $this->belongsTo(PaymentIntent::class); }
    public function student(): BelongsTo { return $this->belongsTo(StudentProfile::class, 'student_id'); }
    public function requestedBy(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function reviewedBy(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
