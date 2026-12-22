<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeeklyTask extends Model
{
    protected $fillable = [
        'student_id', 'assigned_by', 'week_no', 'title', 'body', 'starts_on', 'due_on', 'is_fixed', 'hours', 'status',
        'proof_type', 'proof_path', 'proof_link', 'proof_note', 'submitted_at', 'approved_at', 'feedback',
    ];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'due_on' => 'date', 'is_fixed' => 'boolean', 'submitted_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function rescheduleRequests(): HasMany
    {
        return $this->hasMany(TaskRescheduleRequest::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(TaskEntry::class)->orderBy('entry_date');
    }

    /** A week that has started but was never submitted counts as in progress, not upcoming */
    protected function displayStatus(): Attribute
    {
        return Attribute::get(fn () => $this->status === 'upcoming' && $this->starts_on->lte(today()) ? 'in_progress' : $this->status);
    }

    /** "May 5 – May 9" */
    protected function range(): Attribute
    {
        return Attribute::get(fn () => $this->starts_on->format('M j') . ' – ' . $this->starts_on->copy()->addDays(4)->format('M j'));
    }

    /** What the student handed in: a file name, a link, or nothing */
    protected function proofLabel(): Attribute
    {
        return Attribute::get(fn () => $this->proof_path ? basename($this->proof_path) : $this->proof_link);
    }
}
