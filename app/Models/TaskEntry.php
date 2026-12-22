<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskEntry extends Model
{
    protected $fillable = ['weekly_task_id', 'entry_date', 'body', 'hours'];

    protected function casts(): array
    {
        return ['entry_date' => 'date'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(WeeklyTask::class, 'weekly_task_id');
    }
}
