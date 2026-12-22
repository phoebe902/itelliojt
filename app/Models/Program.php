<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $fillable = ['code', 'name', 'college_id', 'department', 'required_hours', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Keep the legacy "department" text in step with the college name
        static::saving(function (Program $p) {
            if ($p->college_id && ($college = College::find($p->college_id))) {
                $p->department = $college->name;
            }
        });
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /** Faculty supervisors who handle this program */
    public function faculty(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'program_user');
    }

    /** College code and program code together, e.g. CICT-BSIT (just the program code when it has no college) */
    protected function fullCode(): Attribute
    {
        return Attribute::get(fn () => trim(($this->college?->code ? $this->college->code . '-' : '') . $this->code));
    }

    /** OJT hours that apply: the program's own figure if set, otherwise its college's, otherwise the system default */
    protected function hours(): Attribute
    {
        return Attribute::get(fn () => (int) ($this->required_hours
            ?: $this->college?->required_hours
            ?: Setting::get('default_hours', 486)));
    }
}
