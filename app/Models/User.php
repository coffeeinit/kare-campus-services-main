<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'person_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected string $guard_name = 'web';

    public function person()
    {
        return $this->belongsTo(Person::class);
    }

    public function studentIdentity(): HasOne
    {
        return $this->hasOne(StudentIdentity::class);
    }

    public function staffIdentity(): HasOne
    {
        return $this->hasOne(StaffIdentity::class);
    }

    public function isStudentAccount(): bool
    {
        return $this->studentIdentity()->where('identity_status', 'active')->exists();
    }

    public function isStaffAccount(): bool
    {
        return $this->staffIdentity()->where('identity_status', 'active')->exists();
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
