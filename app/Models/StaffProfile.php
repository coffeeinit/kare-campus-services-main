<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffProfile extends Model
{
    protected $fillable = [
        'person_id',
        'institution_id',
        'department_id',
        'employee_number',
        'designation',
        'status',
    ];

    public function person()
    {
        return $this->belongsTo(Person::class);
    }
}
