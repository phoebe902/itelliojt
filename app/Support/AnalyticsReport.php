<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\ActionPlan;
use App\Models\AttendanceLog;
use App\Models\Evaluation;
use App\Models\Program;
use App\Models\RequirementSubmission;
use App\Models\RiskSnapshot;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyTask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything the Analytics page shows, worked out from the live records (risk snapshots, attendance,
 * evaluations, action plans, requirements and tasks), for the students this person is allowed to see.
 * Coordinators are limited to their college by the models themselves; faculty to their own students.
 */
class AnalyticsReport
{
    public const WEEKLY_HOURS = 40;
    public const PERIODS      = [4, 8, 16];

    private ?Collection $students = null;

    public function __construct(private User $user, private int $weeks = 8, private ?int $programId = null)
    {
        $this->weeks = in_array($weeks, self::PERIODS, true) ? $weeks : 8;
    }

    /** Students in scope, before the program filter (used to list the programs that can be picked) */
    private function scoped(): Builder
    {
        return Student::query()->when(
            $this->user->role === UserRole::FacultySupervisor,
            fn ($q) => $q->where('faculty_id', $this->user->id)
        );
    }

    public function programs(): Collection
    {
        return Program::whereIn('id', $this->scoped()->whereNotNull('program_id')->select('program_id'))
            ->orderBy('code')->get(['id', 'code', 'name']);
    }

    public function students(): Collection
    {
        return $this->students ??= $this->scoped()
            ->when($this->programId, fn ($q) => $q->where('program_id', $this->programId))
            ->with(['program:id,code,name', 'company:id,name'])
            ->orderBy('last_name')->orderBy('first_name')
            ->get();
    }

    public function weeks(): int
    {
        return $this->weeks;
    }

    public function build(): array
    {
        $students = $this->students();
        $ids      = $students->pluck('id');

        $evaluations = Evaluation::whereIn('student_id', $ids)->get(['student_id', 'term', 'status', 'score', 'ratings', 'details']);
        $submitted   = $evaluations->filter(fn ($e) => $e->status->value !== 'pending');
        $evalByStudent = $submitted->whereNotNull('score')->groupBy('student_id')->map(fn ($g) => (float) $g->avg('score'));

        $latest = RiskSnapshot::latestFor($ids);

        return [
            'empty'       => $students->isEmpty(),
            'weeks'       => $this->weeks,
            'kpis'        => $this->kpis($students, $submitted),
            'riskTrend'   => $this->riskTrend($students),
            'reasons'     => $this->reasons($students, $latest),
            'hours'       => $this->hoursTrend($students),
            'progress'    => $this->progressBuckets($students),
            'programs'    => $this->byProgram($students, $evalByStudent),
            'evaluations' => $this->evaluationInsights($evaluations, $submitted),
            'plans'       => $this->plans($ids),
            'compliance'  => $this->compliance($ids),
            'companies'   => $this->byCompany($students, $evalByStudent),
            'attention'   => $this->attention($students, $latest),
        ];
    }

    /** One line per student for the CSV export */
    public function exportRows(): Collection
    {
        $students = $this->students();
        $evals    = Evaluation::whereIn('student_id', $students->pluck('id'))->where('status', '!=', 'pending')->whereNotNull('score')
            ->get(['student_id', 'score'])->groupBy('student_id')->map(fn ($g) => round((float) $g->avg('score'), 2));
        $latest   = RiskSnapshot::latestFor($students->pluck('id'));

        return $students->map(fn (Student $s) => [
            $s->student_number,
            $s->full_name,
            $s->program?->code ?? '',
            $s->company?->name ?? '',
            (float) $s->rendered_hours,
            (float) $s->required_hours,
            $s->progress,
            $s->risk_level?->label() ?? '',
            $latest->get($s->id)?->score ?? '',
            $evals->get($s->id) ?? '',
            $s->completed_at ? $s->completed_at->toDateString() : '',
        ]);
    }

    public static function exportHeader(): array
    {
        return ['Student number', 'Name', 'Program', 'Company', 'Hours rendered', 'Hours required', 'Progress %', 'Risk level', 'Risk score', 'Average evaluation (1-5)', 'Completed on'];
    }

    // ---------------------------------------------------------------------------------------

    private function kpis(Collection $students, Collection $submittedEvals): array
    {
        $total  = $students->count();
        $placed = $students->whereNotNull('company_id')->count();
        $score  = $submittedEvals->whereNotNull('score');

        return [
            'total'       => $total,
            'onTrack'     => $students->filter(fn ($s) => $s->risk_level?->value === 'on_track')->count(),
            'atRisk'      => $students->filter(fn ($s) => in_array($s->risk_level?->value, ['medium', 'high'], true))->count(),
            'high'        => $students->filter(fn ($s) => $s->risk_level?->value === 'high')->count(),
            'placed'      => $placed,
            'avgProgress' => $total ? round($students->avg('progress')) : 0,
            'avgEval'     => $score->isNotEmpty() ? round((float) $score->avg('score'), 1) : null,
            'completed'   => $students->whereNotNull('completed_at')->count(),
        ];
    }

    /** Students per risk level, week by week (today's column comes from the live level, earlier ones from the daily snapshots) */
    private function riskTrend(Collection $students): array
    {
        $dates = collect(range($this->weeks - 1, 1))->map(fn ($i) => today()->subWeeks($i));
        $snaps = RiskSnapshot::whereIn('student_id', $students->pluck('id'))
            ->where(function ($q) use ($dates) {
                foreach ($dates as $d) {
                    $q->orWhereDate('snapshot_date', $d->toDateString());
                }
            })
            ->get(['snapshot_date', 'level'])
            ->groupBy(fn ($s) => $s->snapshot_date->toDateString());

        $points = $dates->map(function (Carbon $d) use ($snaps) {
            $g = $snaps->get($d->toDateString(), collect());

            return [
                'label'    => $d->format('M j'),
                'on_track' => $g->where('level', 'on_track')->count(),
                'medium'   => $g->where('level', 'medium')->count(),
                'high'     => $g->where('level', 'high')->count(),
            ];
        })->push([
            'label'    => 'Now',
            'on_track' => $students->filter(fn ($s) => $s->risk_level?->value === 'on_track')->count(),
            'medium'   => $students->filter(fn ($s) => $s->risk_level?->value === 'medium')->count(),
            'high'     => $students->filter(fn ($s) => $s->risk_level?->value === 'high')->count(),
        ])->map(fn ($p) => $p + ['total' => $p['on_track'] + $p['medium'] + $p['high']]);

        return ['points' => $points->values()->all(), 'max' => max(1, (int) $points->max('total'))];
    }

    /** Why students are at risk: the reasons recorded on each at-risk student's newest snapshot */
    private function reasons(Collection $students, Collection $latest): array
    {
        $atRisk = $students->filter(fn ($s) => in_array($s->risk_level?->value, ['medium', 'high'], true));
        $counts = [];

        foreach ($atRisk as $s) {
            foreach ((array) ($latest->get($s->id)?->reasons ?? []) as $r) {
                $key = $r['key'] ?? ($r['label'] ?? null);
                if (! $key) {
                    continue;
                }
                $counts[$key] ??= ['label' => $r['label'] ?? $key, 'count' => 0];
                $counts[$key]['count']++;
            }
        }

        $rows = collect($counts)->sortByDesc('count')->take(6)->map(fn ($r) => $r + [
            'pct' => $atRisk->count() ? (int) round($r['count'] / $atRisk->count() * 100) : 0,
        ])->values()->all();

        return ['rows' => $rows, 'atRisk' => $atRisk->count()];
    }

    /** Hours rendered per week against what the placed interns are expected to render */
    private function hoursTrend(Collection $students): array
    {
        $first  = today()->subWeeks($this->weeks - 1)->startOfWeek();
        $logs   = AttendanceLog::whereIn('student_id', $students->pluck('id'))
            ->whereDate('log_date', '>=', $first->toDateString())
            ->get(['log_date', 'hours']);
        $placed = max(1, $students->whereNotNull('company_id')->count());

        $points = collect(range($this->weeks - 1, 0))->map(function ($i) use ($logs, $placed) {
            $start = today()->subWeeks($i)->startOfWeek();
            $end   = $start->copy()->endOfWeek();
            $hours = (float) $logs->filter(fn ($l) => $l->log_date->between($start, $end))->sum('hours');

            return ['label' => $start->format('M j'), 'hours' => round($hours, 1), 'pct' => min(100, (int) round($hours / ($placed * self::WEEKLY_HOURS) * 100))];
        });

        return ['points' => $points->values()->all(), 'max' => max(1, (float) $points->max('hours')), 'expected' => $placed * self::WEEKLY_HOURS];
    }

    private function progressBuckets(Collection $students): array
    {
        $buckets = ['0–24%' => 0, '25–49%' => 0, '50–74%' => 0, '75–99%' => 0, 'Done' => 0];

        foreach ($students as $s) {
            $p = $s->progress;
            $k = $p >= 100 ? 'Done' : ($p >= 75 ? '75–99%' : ($p >= 50 ? '50–74%' : ($p >= 25 ? '25–49%' : '0–24%')));
            $buckets[$k]++;
        }

        return ['rows' => $buckets, 'max' => max(1, max($buckets))];
    }

    private function byProgram(Collection $students, Collection $evalByStudent): array
    {
        return $students->groupBy(fn ($s) => $s->program_id ?? 0)->map(function (Collection $g) use ($evalByStudent) {
            $scores = $g->map(fn ($s) => $evalByStudent->get($s->id))->filter(fn ($v) => $v !== null);

            return [
                'code'     => $g->first()->program?->code ?? '—',
                'name'     => $g->first()->program?->name ?? 'No program yet',
                'students' => $g->count(),
                'progress' => (int) round($g->avg('progress')),
                'onTrack'  => (int) round($g->filter(fn ($s) => $s->risk_level?->value === 'on_track')->count() / $g->count() * 100),
                'high'     => $g->filter(fn ($s) => $s->risk_level?->value === 'high')->count(),
                'placed'   => (int) round($g->whereNotNull('company_id')->count() / $g->count() * 100),
                'eval'     => $scores->isNotEmpty() ? round((float) $scores->avg(), 1) : null,
            ];
        })->sortBy('code')->values()->all();
    }

    private function evaluationInsights(Collection $all, Collection $submitted): array
    {
        // Each evaluation is read against the form it was filled in with, so rows the administrator
        // later renamed or removed still count under the name they had.
        $rows = [];
        foreach ($submitted as $e) {
            foreach (EvaluationCriteria::all(EvaluationCriteria::formFor($e)) as $c) {
                if (is_numeric($e->ratings[$c['key']] ?? null)) {
                    $rows[$c['key']]['label'] = $c['label'];
                    $rows[$c['key']]['vals'][] = (float) $e->ratings[$c['key']];
                }
            }
        }

        $criteria = collect($rows)->map(fn ($r) => [
            'label' => $r['label'], 'avg' => round(array_sum($r['vals']) / count($r['vals']), 2), 'n' => count($r['vals']),
        ])->values();

        $terms = $submitted->whereNotNull('score')->groupBy(fn ($e) => $e->term)->map(fn ($g, $term) => [
            'label' => ucfirst(str_replace('_', ' ', $term)), 'avg' => round((float) $g->avg('score'), 1), 'n' => $g->count(),
        ])->values();

        return [
            'criteria' => $criteria->all(),
            'weakest'  => $criteria->sortBy('avg')->first(),
            'strongest' => $criteria->sortByDesc('avg')->first(),
            'terms'    => $terms->all(),
            'waiting'  => $all->where('status.value', 'pending')->count(),
            'toReview' => $all->filter(fn ($e) => in_array($e->status->value, ['submitted', 'flagged'], true))->count(),
            'reviewed' => $all->where('status.value', 'reviewed')->count(),
            'flagged'  => $all->where('status.value', 'flagged')->count(),
        ];
    }

    /** Do action plans help? Plans started in the chosen period, by how they ended */
    private function plans(Collection $ids): array
    {
        $plans = ActionPlan::whereIn('student_id', $ids)->where('started_on', '>=', today()->subWeeks($this->weeks)->toDateString())->get(['status', 'outcome']);

        $helped    = $plans->where('outcome', 'helped')->count();
        $notHelped = $plans->where('outcome', 'not_helped')->count();

        return [
            'total'     => $plans->count(),
            'open'      => $plans->whereIn('status', ['pending', 'active'])->count(),
            'helped'    => $helped,
            'notHelped' => $notHelped,
            'abandoned' => $plans->where('outcome', 'abandoned')->count(),
            'declined'  => $plans->where('outcome', 'declined')->count(),
            'rate'      => ($helped + $notHelped) > 0 ? (int) round($helped / ($helped + $notHelped) * 100) : null,
        ];
    }

    private function compliance(Collection $ids): array
    {
        $subs = RequirementSubmission::whereIn('student_id', $ids)->get(['status']);
        $subTotal = $subs->count();

        $tasks   = WeeklyTask::whereIn('student_id', $ids)->get(['status', 'due_on']);
        $overdue = $tasks->filter(fn ($t) => $t->due_on && $t->due_on->lt(today()) && in_array($t->status, ['upcoming', 'in_progress', 'revision'], true))->count();

        return [
            'requirements' => [
                'total'    => $subTotal,
                'approved' => $subs->where('status', 'approved')->count(),
                'waiting'  => $subs->where('status', 'submitted')->count(),
                'rejected' => $subs->where('status', 'rejected')->count(),
                'rate'     => $subTotal ? (int) round($subs->where('status', 'approved')->count() / $subTotal * 100) : null,
            ],
            'tasks' => [
                'total'    => $tasks->count(),
                'approved' => $tasks->where('status', 'approved')->count(),
                'waiting'  => $tasks->where('status', 'submitted')->count(),
                'revision' => $tasks->where('status', 'revision')->count(),
                'overdue'  => $overdue,
                'rate'     => $tasks->count() ? (int) round($tasks->where('status', 'approved')->count() / $tasks->count() * 100) : null,
            ],
        ];
    }

    private function byCompany(Collection $students, Collection $evalByStudent): array
    {
        return $students->whereNotNull('company_id')->groupBy('company_id')->map(function (Collection $g) use ($evalByStudent) {
            $scores = $g->map(fn ($s) => $evalByStudent->get($s->id))->filter(fn ($v) => $v !== null);

            return [
                'name'     => $g->first()->company?->name ?? 'Company',
                'interns'  => $g->count(),
                'progress' => (int) round($g->avg('progress')),
                'eval'     => $scores->isNotEmpty() ? round((float) $scores->avg(), 1) : null,
            ];
        })->sortByDesc('interns')->take(6)->values()->all();
    }

    /** The interns who need help first: high risk, highest score first */
    private function attention(Collection $students, Collection $latest): array
    {
        return $students->filter(fn ($s) => $s->risk_level?->value === 'high')
            ->sortByDesc(fn ($s) => $latest->get($s->id)?->score ?? 0)
            ->take(8)
            ->map(fn (Student $s) => [
                'student'  => $s,
                'score'    => $latest->get($s->id)?->score,
                'reason'   => collect($latest->get($s->id)?->reasons ?? [])->first()['label'] ?? null,
                'progress' => $s->progress,
            ])->values()->all();
    }
}
