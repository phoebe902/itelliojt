<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An intern who is behind schedule asks to work on a weekend or holiday. Only the company supervisor can approve it. */
class RestDayRequest extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\CollegeScope('student_id'));
    }

    protected $fillable = ['student_id', 'work_date', 'reason', 'risk_level', 'status', 'response', 'decided_by', 'decided_at'];

    protected function casts(): array
    {
        return ['work_date' => 'date', 'decided_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
