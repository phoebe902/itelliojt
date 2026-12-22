<?php

namespace App\Models;

use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Student extends Model
{

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\CollegeScope());
    }
    use HasFactory;

    protected $fillable = [
        'student_number', 'first_name', 'last_name', 'company_id',
        'required_hours', 'rendered_hours', 'carried_hours', 'risk_level','program_id', 'faculty_id'
    ];

    /** Has the intern verified at least the OJT hours their program requires? Evaluations open only then. */
    public function hasCompletedHours(): bool
    {
        return (int) $this->required_hours > 0 && (int) $this->rendered_hours >= (int) $this->required_hours;
    }

    protected function casts(): array
    {
        return ['risk_level' => RiskLevel::class, 'completed_at' => 'datetime'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
/** Average OJT completion across all students, 0-100 */
public static function averageCompletion(): float
{
    return (float) static::query()
        ->selectRaw('AVG(rendered_hours / NULLIF(required_hours, 0)) * 100 as pct')
        ->value('pct');
}
    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => "{$this->first_name} {$this->last_name}");
    }

    protected function initials(): Attribute
    {
        return Attribute::get(fn () => strtoupper(
            mb_substr($this->first_name, 0, 1) . mb_substr($this->last_name, 0, 1)
        ));
    }

    protected function progress(): Attribute
    {
        return Attribute::get(fn () => $this->required_hours > 0
            ? min(100, (int) round($this->rendered_hours / $this->required_hours * 100))
            : 0);
    }

    /** Every word typed must match the name, student number or company, so "juan cruz" finds Juan Dela Cruz */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $words = preg_split('/\s+/', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $like = '%' . addcslashes($word, '%_\\') . '%';
            $query->where(fn ($q) => $q
                ->where('first_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhere('student_number', 'like', $like)
                ->orWhereHas('company', fn ($c) => $c->where('name', 'like', $like)));
        }

        return $query;
    }
    public function program(): BelongsTo
{
    return $this->belongsTo(Program::class);
}

public function placements(): HasMany
{
    return $this->hasMany(Placement::class);
}

public function submissions(): HasMany
{
    return $this->hasMany(RequirementSubmission::class);
}

public function evaluations(): HasMany
{
    return $this->hasMany(Evaluation::class);
}

public function attendanceLogs(): HasMany
{
    return $this->hasMany(AttendanceLog::class);   // table is added in part C
}

public function faculty(): BelongsTo
{
    return $this->belongsTo(User::class, 'faculty_id');
}

public function notes(): HasMany
{
    return $this->hasMany(ProgressNote::class);
}

public function weeklyTasks(): HasMany
{
    return $this->hasMany(WeeklyTask::class)->orderBy('week_no');
}

public function applications(): HasMany
{
    return $this->hasMany(Application::class);
}

public function riskSnapshots(): HasMany
{
    return $this->hasMany(RiskSnapshot::class)->orderByDesc('snapshot_date');
}

public function actionPlans(): HasMany
{
    return $this->hasMany(ActionPlan::class)->orderByDesc('id');
}

/** The plan the student is working on (or waiting to have approved), if any */
/** Medium or high risk. On-track students (and students not rated yet) are not at risk and are never asked to make an action plan */
public function isAtRisk(): bool
{
    return in_array($this->risk_level, [RiskLevel::Medium, RiskLevel::High], true);
}

public function openActionPlan(): ?ActionPlan
{
    return $this->actionPlans()->open()->with('items')->first();
}
}
