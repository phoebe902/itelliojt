<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class RiskSnapshot extends Model
{

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\CollegeScope('student_id'));
    }
    protected $fillable = ['student_id', 'snapshot_date', 'level', 'score', 'coverage', 'hours_short', 'projected_finish', 'reasons', 'previous_level', 'worsened', 'confidence'];

    protected function casts(): array
    {
        return [
            'snapshot_date'    => 'date',
            'projected_finish' => 'date',
            'reasons'          => 'array',
            'coverage'         => 'float',
            'hours_short'      => 'float',
            'score'            => 'integer',
            'worsened'         => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** False until `php artisan migrate` has added the stage 59 columns, so older databases keep working instead of showing a 500 */
    public static function hasAlertColumns(): bool
    {
        static $has = null;

        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('risk_snapshots', 'worsened');
    }

    /** The newest snapshot of each student, keyed by student id */
    public static function latestFor(iterable $studentIds): Collection
    {
        return static::whereIn('student_id', $studentIds)->orderByDesc('snapshot_date')->get()->unique('student_id')->keyBy('student_id');
    }

    /** The newest snapshot that is at least a week old, keyed by student id (what "last week" looked like) */
    public static function weekAgoFor(iterable $studentIds): Collection
    {
        return static::whereIn('student_id', $studentIds)
            ->whereDate('snapshot_date', '<=', today()->subDays(6))
            ->orderByDesc('snapshot_date')->get()->unique('student_id')->keyBy('student_id');
    }

    /** Is the student getting better or worse than a week ago? A change of 5 points or more counts. */
    public static function trend(?self $now, ?self $before): ?array
    {
        if (! $now || ! $before) {
            return null;
        }

        $delta = $now->score - $before->score;

        return [
            'delta'     => $delta,
            'direction' => $delta <= -5 ? 'better' : ($delta >= 5 ? 'worse' : 'same'),
            'since'     => $before->snapshot_date,
        ];
    }
}
