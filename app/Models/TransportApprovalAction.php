<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportApprovalAction extends Model
{
    use HasFactory;

    protected $fillable = ['application_id', 'actor_id', 'action', 'from_status', 'to_status', 'notes'];

    public function application(): BelongsTo { return $this->belongsTo(TransportApplication::class, 'application_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
}
