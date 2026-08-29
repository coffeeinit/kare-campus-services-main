<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportRoute extends Model
{
    use HasFactory;

    protected $fillable = ['institution_id', 'code', 'name', 'is_active', 'direction', 'departure_time', 'return_time', 'notes'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'departure_time' => 'datetime:H:i', 'return_time' => 'datetime:H:i'];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TransportRouteStop::class, 'route_id')->orderBy('sequence');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(TransportApplication::class, 'route_id');
    }
}
