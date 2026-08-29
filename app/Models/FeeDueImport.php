<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeDueImport extends Model
{
    use HasFactory;
    protected $fillable = ['academic_period_id', 'source_file', 'source_type', 'status', 'total_rows', 'imported_rows', 'failed_rows', 'errors', 'created_by'];
    protected function casts(): array { return ['errors' => 'array']; }
    public function academicPeriod(): BelongsTo { return $this->belongsTo(AcademicPeriod::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
