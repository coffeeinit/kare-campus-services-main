<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportStop extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'latitude', 'longitude', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function routeStops(): HasMany
    {
        return $this->hasMany(TransportRouteStop::class, 'stop_id');
    }
}
