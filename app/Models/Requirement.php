<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requirement extends Model
{
    public const PHASES = [
        'before' => 'Before OJT',
        'during' => 'During OJT duty',
        'after'  => 'After OJT duty',
    ];

    public const TYPES = [
        'document'      => 'Document (submitted by the student)',
        'participation' => 'Participation (confirmed by the coordinator)',
        'received'      => 'Received from the HTE (recorded by the coordinator)',
    ];

    public const RECURRENCES = [
        'none'    => 'One-time',
        'monthly' => 'Every month',
        'weekly'  => 'Every week',
    ];

    protected $fillable = [
        'name', 'description', 'phase', 'type', 'recurrence', 'due_on', 'is_required', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'is_required' => 'boolean'];
    }

    /** Deadline the coordinator set for a whole phase (before / during / after), or null */
    public static function phaseDeadline(string $phase): ?\Illuminate\Support\Carbon
    {
        $value = Setting::get('requirement_deadline_' . $phase);

        return $value ? \Illuminate\Support\Carbon::parse($value)->startOfDay() : null;
    }

    /** @return array<string, ?\Illuminate\Support\Carbon> */
    public static function phaseDeadlines(): array
    {
        return collect(array_keys(self::PHASES))->mapWithKeys(fn ($p) => [$p => self::phaseDeadline($p)])->all();
    }

    /**
     * The date a one-time requirement is due: its own date, otherwise its phase's deadline.
     * Monthly / weekly requirements follow the schedule rules instead.
     */
    protected function effectiveDueOn(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::get(fn () => $this->recurrence === 'none'
            ? ($this->due_on ?? self::phaseDeadline((string) $this->phase))
            : $this->due_on);
    }

    /** Programs this requirement is limited to. Empty = applies to every program. */
    public function programs(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'program_requirement')->withPivot('due_on')->withTimestamps();
    }

    /** Requirements a student of this program has to meet (universal ones plus those limited to the program) */
    public function scopeForProgram($query, ?int $programId)
    {
        return $query->where(function ($w) use ($programId) {
            $w->whereDoesntHave('programs');

            if ($programId) {
                $w->orWhereHas('programs', fn ($p) => $p->where('programs.id', $programId));
            }
        });
    }

    public function appliesToProgram(?int $programId): bool
    {
        return $this->programs->isEmpty() || ($programId && $this->programs->contains('id', $programId));
    }

    public function appliesTo(Student $student): bool
    {
        return $this->appliesToProgram($student->program_id);
    }

    /** Deadline for this student: the program's own date, else the requirement's / phase deadline */
    public function dueOnFor(?Student $student): ?\Illuminate\Support\Carbon
    {
        if ($student && $this->recurrence === 'none' && $student->program_id) {
            $own = $this->programs->firstWhere('id', $student->program_id)?->pivot?->due_on;

            if ($own) {
                return \Illuminate\Support\Carbon::parse($own)->startOfDay();
            }
        }

        return $this->effective_due_on;
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(RequirementSubmission::class);
    }
}
