<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportFeeSyncLog extends Model
{
    use HasFactory;

    protected $fillable = ['application_id', 'fee_due_id', 'operation', 'status', 'idempotency_key', 'error_message', 'synced_at'];

    protected function casts(): array { return ['synced_at' => 'datetime']; }
    public function application(): BelongsTo { return $this->belongsTo(TransportApplication::class, 'application_id'); }
    public function feeDue(): BelongsTo { return $this->belongsTo(FeeDue::class, 'fee_due_id'); }
}
