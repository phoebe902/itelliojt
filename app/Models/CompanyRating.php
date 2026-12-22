<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An intern's 1 to 5 rating of the company that hosted them. companies.rating is the average of these.
 * Ratings from earlier batches have no student (student_id is null) and a batch label such as "AY 2025-2026".
 */
class CompanyRating extends Model
{
    protected $fillable = ['company_id', 'student_id', 'score', 'comment', 'batch'];

    protected static function booted(): void
    {
        $refresh = fn (CompanyRating $r) => $r->company?->refreshRating();
        static::saved($refresh);
        static::deleted($refresh);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
