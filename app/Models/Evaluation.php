<?php

namespace App\Models;

use App\Enums\EvaluationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\CollegeScope('student_id'));
    }
    protected $fillable = [
        'student_id', 
        'term', 
        'evaluator_name', 
        'status', 'score', 
        'due_on',
        'submitted_on',
        'ratings',
        'details',
        'comment',
        'recommendation',
        'signed_pdf_path',
        'signed_at',
        'signed_by',
        'signer_name',
        'signer_serial',
        'signer_issuer',
        'signed_pdf_sha256',
    ];

    protected function casts(): array
    {
        return [
            'status' => EvaluationStatus::class,
            'score' => 'decimal:1',
            'due_on' => 'date',
            'submitted_on' => 'date',
            'ratings' => 'array',
            'details' => 'array',
            'signed_at' => 'datetime',
        ];
    }

    public function isSigned(): bool
    {
        return $this->signed_pdf_path !== null;
    }

    public function student(): BelongsTo{
        return $this -> belongsTo(Student::class);

    }

    public function scopeTerm(Builder $query, string $term):Builder{
        return $query-> where('term', $term);
    }
    public function scopeAwaitingReview(Builder $query):Builder{
        return $query->whereIn('status', EvaluationStatus::awaitingReviewValues());
    }

    public function scopeSubmitted(Builder $query): Builder{
        return $query ->whereIn('status', EvaluationStatus::submittedValues());
    }

    public function scopePending(Builder $query):Builder{
        return $query->where('status', EvaluationStatus::Pending->value);
    }
}
