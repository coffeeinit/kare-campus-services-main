<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportMedia extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'bus_id', 'media_type', 'path', 'mime_type', 'size_bytes', 'uploaded_by'];

    public function student(): BelongsTo { return $this->belongsTo(StudentProfile::class, 'student_id'); }
    public function bus(): BelongsTo { return $this->belongsTo(TransportBus::class, 'bus_id'); }
    public function uploadedBy(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
