<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeHead extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'service_type', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function schedules(): HasMany { return $this->hasMany(FeeSchedule::class); }
}
