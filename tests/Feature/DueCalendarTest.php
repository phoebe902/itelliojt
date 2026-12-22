<?php

use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\WeeklyTask;
use App\Support\DueCalendar;

it('lists an intern\'s open weekly tasks with a tone for how close they are', function () {
    $s = makeStudent();
    WeeklyTask::create(['student_id' => $s->id, 'week_no' => 1, 'title' => 'Late one', 'starts_on' => today()->subDays(10), 'due_on' => today()->subDays(2), 'hours' => 40, 'status' => 'in_progress']);
    WeeklyTask::create(['student_id' => $s->id, 'week_no' => 2, 'title' => 'Soon', 'starts_on' => today(), 'due_on' => today()->addDays(2), 'hours' => 40, 'status' => 'in_progress']);
    WeeklyTask::create(['student_id' => $s->id, 'week_no' => 3, 'title' => 'Later', 'starts_on' => today(), 'due_on' => today()->addDays(20), 'hours' => 40, 'status' => 'upcoming']);
    WeeklyTask::create(['student_id' => $s->id, 'week_no' => 4, 'title' => 'Done', 'starts_on' => today(), 'due_on' => today()->addDays(1), 'hours' => 40, 'status' => 'approved']);

    $tones = collect(DueCalendar::forStudent($s))->pluck('tone', 'title');

    expect($tones['Week 1: Late one'])->toBe('rose')
        ->and($tones['Week 2: Soon'])->toBe('amber')
        ->and($tones['Week 3: Later'])->toBe('blue')
        ->and($tones->has('Week 4: Done'))->toBeFalse();
});

it('shows pending evaluation deadlines to staff, grouped by date', function () {
    foreach ([makeStudent(), makeStudent()] as $s) {
        Evaluation::create(['student_id' => $s->id, 'term' => 'midterm', 'status' => 'pending', 'due_on' => today()->addDays(5)]);
    }

    $dues = DueCalendar::forStaff(makeUser(UserRole::Coordinator));

    expect($dues)->toHaveCount(1)->and($dues[0]['title'])->toContain('(2)');
});

it('renders the notification pages with the calendar', function () {
    [$intern] = makeIntern(['company_id' => makeCompany()->id]);
    $this->actingAs($intern)->get(route('student.notifications.index'))->assertOk()->assertSee('Due dates');
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('coordinator.notifications.index'))->assertOk()->assertSee('Due dates');
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('inbox.index'))->assertOk()->assertSee('Due dates');
});
