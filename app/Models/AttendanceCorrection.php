<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrection extends Model
{
    protected $fillable = ['student_id', 'log_date', 'time_in', 'time_out', 'reason', 'status', 'response', 'decided_by', 'decided_at'];

    protected function casts(): array
    {
        return ['log_date' => 'date', 'decided_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
