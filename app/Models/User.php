<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'username', 'first_name', 'last_name', 'email', 'password',
        'role', 'status', 'student_number', 'company_id', 'college_id', 'department', 'privacy_accepted_at', 'email_reminders',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'email_reminders'   => 'boolean',
            'role'              => UserRole::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }

    /** Partner companies a faculty supervisor follows (their interns are the students placed there) */
    public function companies(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user')->withTimestamps();
    }

    /** Programs a faculty supervisor handles */
    public function programs(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'program_user');
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->first_name} {$this->last_name}") ?: ($this->username ?? 'User'));
    }

    protected function initials(): Attribute
    {
        return Attribute::get(function () {
            $f = mb_substr((string) $this->first_name, 0, 1);
            $l = mb_substr((string) $this->last_name, 0, 1);

            return strtoupper($f . $l) ?: strtoupper(mb_substr((string) $this->username, 0, 2));
        });
    }

    /** The student record behind an intern account (matched by student number) */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'student_number', 'student_number');
    }
}
