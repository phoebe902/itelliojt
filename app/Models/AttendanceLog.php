<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceLog extends Model
{
    protected $fillable=['student_id', 'log_date', 'time_in', 'time_out', 'hours', 'status', 'verified_at', 'verified_by', 'is_flagged', 'note'];
    protected function casts():array
    {
        return ['log_date' => 'date', 'verified_at' => 'datetime', 'is_flagged' => 'boolean'];
    }

    public function student():BelongsTo{
        return $this->belongsTo(Student::class);
    }
}
