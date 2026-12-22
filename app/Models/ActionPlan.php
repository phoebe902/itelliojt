<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActionPlan extends Model
{

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\CollegeScope('student_id'));
    }
    public const OPEN = ['pending', 'active'];

    protected $fillable = [
        'student_id', 'status', 'level_at_start', 'score_at_start', 'reasons', 'started_on', 'review_on',
        'decided_by', 'decided_at', 'coordinator_note', 'outcome', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'reasons'    => 'array',
            'started_on' => 'date',
            'review_on'  => 'date',
            'decided_at' => 'datetime',
            'closed_at'  => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ActionPlanItem::class)->orderBy('id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN);
    }

    protected function isOpen(): Attribute
    {
        return Attribute::get(fn () => in_array($this->status, self::OPEN, true));
    }
}
