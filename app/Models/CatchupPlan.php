<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatchupPlan extends Model
{
    protected $fillable = ['student_id', 'plan', 'schedule', 'expected_finish', 'status', 'proposal', 'response', 'decided_by', 'decided_at'];

    protected function casts(): array
    {
        return ['expected_finish' => 'date', 'proposal' => 'array', 'decided_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
