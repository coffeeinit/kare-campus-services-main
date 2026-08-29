<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostelPermissionRequest extends Model
{
    use HasFactory;
    protected $fillable = ['student_id', 'from_at', 'to_at', 'permission_type', 'reason', 'status', 'review_notes', 'reviewed_by', 'reviewed_at'];
    protected function casts(): array { return ['from_at' => 'datetime', 'to_at' => 'datetime', 'reviewed_at' => 'datetime']; }
    public function student(): BelongsTo { return $this->belongsTo(StudentProfile::class, 'student_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
