<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskRescheduleRequest extends Model
{

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\CollegeScope('student_id'));
    }
    protected $fillable = [
        'weekly_task_id', 'student_id', 'current_due_on', 'proposed_due_on', 'reason',
        'status', 'response', 'decided_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return ['current_due_on' => 'date', 'proposed_due_on' => 'date', 'decided_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(WeeklyTask::class, 'weekly_task_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
