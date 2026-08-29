<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffIdentity extends Model
{
    use HasFactory;
    protected $fillable = ['user_id', 'person_id', 'employee_number', 'department', 'designation', 'identity_status', 'activated_at', 'deactivated_at'];
    protected function casts(): array { return ['activated_at' => 'datetime', 'deactivated_at' => 'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function person(): BelongsTo { return $this->belongsTo(Person::class); }
}
