<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class College extends Model
{
    protected $fillable = ['code', 'name', 'required_hours', 'is_active', 'logo_path'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Partner companies that take this college's interns */
    public function companies(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'college_company')->withTimestamps();
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    /** Coordinators assigned to this college */
    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function coordinators(): HasMany
    {
        return $this->staff()->where('role', UserRole::Coordinator->value);
    }

    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(Student::class, Program::class)->withoutGlobalScopes();
    }
}
