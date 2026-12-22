<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Company extends Model
{
    /** @use HasFactory<\Database\Factories\CompanyFactory> */
    use HasFactory;
    protected $fillable= ['name', 'industry', 'capacity', 'rating', 'supervisor_name', 'city', 'work_mode', 'about', 'focus',
        'contact_email', 'contact_phone', 'address', 'agreement_type', 'agreement_start', 'agreement_end', 'partnership_notes'];

    public const AGREEMENT_TYPES = ['MOA', 'MOU', 'Letter of intent', 'Other'];
     public function casts(): array
     {
        return [
            'rating'=>'decimal:1',
            'is_active'=> 'boolean',
            'focus' => 'array',
            'agreement_start' => 'date',
            'agreement_end' => 'date',
        ];
     }
    /** Colleges this company is a partner of */
    public function colleges(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(College::class, 'college_company')->withTimestamps();
    }

    public function students():HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(CompanyRating::class);
    }

    /** Keep companies.rating equal to the average of the interns' ratings (null when nobody has rated) */
    public function refreshRating(): void
    {
        $avg = $this->ratings()->avg('score');
        $this->forceFill(['rating' => $avg === null ? null : round((float) $avg, 1)])->saveQuietly();
    }
    /** none | active | expiring (within 60 days) | expired */
    protected function agreementStatus(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->agreement_type && ! $this->agreement_start && ! $this->agreement_end) {
                return 'none';
            }
            if ($this->agreement_end && $this->agreement_end->isPast() && ! $this->agreement_end->isToday()) {
                return 'expired';
            }
            if ($this->agreement_end && $this->agreement_end->lte(today()->addDays(60))) {
                return 'expiring';
            }

            return 'active';
        });
    }

    protected function initials(): Attribute
    {
        return Attribute::get(fn () => self::makeInitials($this->name));
    }
    public function supervisorInitials(): Attribute
    {
        return Attribute::get(fn() => self::makeInitials($this->supervisor_name??''));
    }

    protected function openSlots():Attribute{
        return Attribute::get(fn ()=> max(
            0,
            $this->capacity - ($this->students_count ?? $this->students()->count())
        ));
    }
    private static function makeInitials(string $text): string
    {
        return Str::of($text)->headline()->explode(' ')->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }

    /** Faculty supervisors who follow the interns placed here */
    public function faculty(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user')->withTimestamps();
    }
}
