<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Placement extends Model
{

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\CollegeScope('student_id'));
    }
    protected $fillable = ['student_id', 'company_id', 'start_date', 'end_date', 'status', 'notes', 'awaiting_start', 'logs_activated_at', 'activated_by'];


    protected function casts():array{
        return ['start_date' => 'date', 'end_date' => 'date', 'awaiting_start' => 'boolean', 'logs_activated_at' => 'datetime'];

    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function company(): BelongsTo{
        return $this->belongsTo(Company::class);
    }

    /**
     * Why this intern cannot log attendance yet, or null when logs are open.
     * A new placement waits for the company supervisor to set the start date; logs then open on that date.
     */
    public static function startBlock(Student $student, ?\Illuminate\Support\Carbon $on = null): ?string
    {
        $on ??= today();
        $placement = static::withoutGlobalScopes()->active()->where('student_id', $student->id)->latest('id')->first();

        if (! $placement) {
            return null;
        }
        // Even when the company supervisor has accepted the intern, logs stay closed until the before-OJT requirements are approved
        if ($pending = static::requirementBlock($student)) {
            return $pending;
        }
        if ($placement->awaiting_start) {
            return 'Your company supervisor has not set your start date yet. Attendance opens as soon as they do.';
        }
        if ($placement->start_date && $placement->start_date->gt($on)) {
            return 'Your OJT starts on ' . $placement->start_date->format('l, M j') . '. Attendance opens that day.';
        }

        return null;
    }

    /** Required one-time "Before OJT" requirements of the intern's program that are not approved yet */
    public static function requirementBlock(Student $student): ?string
    {
        $required = Requirement::with('programs')->where('phase', 'before')->where('recurrence', 'none')->where('is_required', true)
            ->get()->filter(fn (Requirement $r) => $r->appliesTo($student));

        if ($required->isEmpty()) {
            return null;
        }

        $approved = RequirementSubmission::withoutGlobalScopes()->where('student_id', $student->id)->where('status', 'approved')
            ->whereIn('requirement_id', $required->pluck('id'))->pluck('requirement_id');

        $missing = $required->whereNotIn('id', $approved)->pluck('name')->values();

        if ($missing->isEmpty()) {
            return null;
        }

        return 'Your attendance logs open once your before-OJT requirements are approved. Still needed: '
            . $missing->take(3)->implode(', ') . ($missing->count() > 3 ? ' and ' . ($missing->count() - 3) . ' more' : '') . '.';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
