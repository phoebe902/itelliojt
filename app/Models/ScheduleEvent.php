<?php

namespace App\Models;

use App\Enums\EventType;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleEvent extends Model
{

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\CollegeScope('student_id', true));
    }
    protected $fillable = ['title', 'type', 'student_id', 'created_by', 'shared', 'college_id', 'program_id', 'location', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return [
            'shared'    => 'boolean',
            'type'      => EventType::class,
            'starts_at' => 'datetime',
            'ends_at'   => 'datetime',
        ];
    }

    public function scopeVisibleTo(Builder $query, $user): Builder
    {
        return $query
            ->when($user->role === UserRole::Coordinator && $user->college_id, fn ($q) => $q->where(fn ($w) => $w
                ->whereNull('college_id')->orWhere('college_id', $user->college_id)->orWhere('created_by', $user->id)))
            ->when($user->role === UserRole::FacultySupervisor, function ($q) use ($user) {
                // programs and college come from the interns they follow (and any programs recorded on the account)
                $mine     = Student::where('faculty_id', $user->id);
                $programs = $user->programs()->pluck('programs.id')->merge((clone $mine)->pluck('program_id'))->filter()->unique()->values();
                $colleges = collect([$user->college_id])->merge($user->programs()->pluck('programs.college_id'))->filter()->unique()->values();

                $q->where(fn ($w) => $w
                    ->where('created_by', $user->id)
                    ->orWhereIn('student_id', Student::where('faculty_id', $user->id)->select('id'))
                    ->orWhere(fn ($s) => $s->where('shared', true)->where(fn ($t) => $t
                        ->whereIn('program_id', $programs)
                        ->orWhere(fn ($u) => $u->whereNull('program_id')->where(fn ($v) => $v->whereNull('college_id')->orWhereIn('college_id', $colleges))))));
            });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Coordinators change any event they can see; faculty only the ones they added themselves */
    public function canBeChangedBy(?User $user): bool
    {
        return match ($user?->role) {
            UserRole::Coordinator       => true,
            UserRole::FacultySupervisor => $this->created_by !== null && $this->created_by === $user->id,
            default                     => false,
        };
    }

    public function hasEnded(): bool
    {
        return ($this->ends_at ?? $this->starts_at->copy()->addHour())->isPast();
    }

    // "45 min", "1 hr", "1 hr 30 min" (null when there is no end time)
    protected function durationLabel(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->ends_at) {
                return null;
            }

            $minutes = (int) round($this->starts_at->diffInMinutes($this->ends_at, true));
            $hours   = intdiv($minutes, 60);
            $rest    = $minutes % 60;

            return match (true) {
                $hours === 0 => "{$rest} min",
                $rest === 0  => "{$hours} hr",
                default      => "{$hours} hr {$rest} min",
            };
        });
    }

    // "Joshua Mendoza · Room 204 · 1 hr"
    protected function subtitle(): Attribute
    {
        return Attribute::get(fn () => collect([
            $this->student?->full_name,
            $this->location,
            $this->duration_label,
        ])->filter()->join(' · '));
    }
}