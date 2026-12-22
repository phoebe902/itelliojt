<?php

use App\Enums\UserRole;
use App\Models\College;
use App\Models\Program;
use App\Models\ScheduleEvent;

function eventForm(array $over = []): array
{
    return array_merge([
        'title' => 'Check-in', 'type' => 'meeting', 'date' => today()->addDay()->toDateString(),
        'start_time' => '09:00', 'end_time' => '10:00',
    ], $over);
}

it('adds, edits and deletes an event as a coordinator', function () {
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->post(route('schedule.store'), eventForm(['location' => 'Room 1']))->assertSessionHas('status');
    $event = ScheduleEvent::first();
    expect($event->created_by)->toBe($coord->id);

    $this->actingAs($coord)->put(route('schedule.update', $event), eventForm(['title' => 'Moved visit', 'type' => 'visit', 'start_time' => '14:00', 'end_time' => '15:30']))
        ->assertSessionHas('status', 'Event updated.');
    $event->refresh();
    expect($event->title)->toBe('Moved visit')->and($event->type->value)->toBe('visit')
        ->and($event->starts_at->format('H:i'))->toBe('14:00')->and($event->ends_at->format('H:i'))->toBe('15:30');

    $this->actingAs($coord)->delete(route('schedule.destroy', $event))->assertSessionHas('status', 'Event deleted.');
    expect(ScheduleEvent::count())->toBe(0);
});

it('rejects an end time before the start time when editing', function () {
    $coord = makeUser(UserRole::Coordinator);
    $event = ScheduleEvent::create(['title' => 'A', 'type' => 'meeting', 'starts_at' => now()->addDay()->setTime(9, 0), 'created_by' => $coord->id]);

    $this->actingAs($coord)->put(route('schedule.update', $event), eventForm(['start_time' => '11:00', 'end_time' => '10:00']))
        ->assertSessionHasErrors('end_time');
});

it('repeats an event weekly as separate events', function () {
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->post(route('schedule.store'), eventForm(['repeat_weeks' => 3]))->assertSessionHas('status');

    $events = ScheduleEvent::orderBy('starts_at')->get();
    expect($events)->toHaveCount(4)
        ->and($events[1]->starts_at->toDateString())->toBe($events[0]->starts_at->copy()->addWeek()->toDateString());

    // Editing one leaves the others alone
    $this->actingAs($coord)->put(route('schedule.update', $events[1]), eventForm(['title' => 'Only this week', 'date' => $events[1]->starts_at->toDateString()]));
    expect(ScheduleEvent::where('title', 'Only this week')->count())->toBe(1);
});

it('lets faculty change only their own events and see only their own students', function () {
    $faculty = makeUser(UserRole::FacultySupervisor);
    $other   = makeUser(UserRole::FacultySupervisor);
    $mine    = makeStudent(['faculty_id' => $faculty->id, 'first_name' => 'Mine', 'last_name' => 'Intern']);
    $theirs  = makeStudent(['faculty_id' => $other->id, 'first_name' => 'Theirs', 'last_name' => 'Intern']);

    // Cannot book a student that is not theirs
    $this->actingAs($faculty)->post(route('schedule.store'), eventForm(['student_id' => $theirs->id]))->assertSessionHasErrors('student_id');
    $this->actingAs($faculty)->post(route('schedule.store'), eventForm(['student_id' => $mine->id, 'title' => 'My visit']))->assertSessionHas('status');

    $own   = ScheduleEvent::where('title', 'My visit')->first();
    $coord = ScheduleEvent::create(['title' => 'Coordinator briefing', 'type' => 'meeting', 'starts_at' => now()->addDay()->setTime(9, 0), 'student_id' => $theirs->id]);

    $this->actingAs($faculty)->put(route('schedule.update', $own), eventForm(['title' => 'Renamed']))->assertSessionHas('status');
    $this->actingAs($faculty)->put(route('schedule.update', $coord), eventForm())->assertForbidden();
    $this->actingAs($faculty)->delete(route('schedule.destroy', $coord))->assertForbidden();
    expect(ScheduleEvent::count())->toBe(2);

    // The page lists their own event and hides the other faculty's student's event
    $this->actingAs($faculty)->get(route('schedule.index', ['week' => $own->starts_at->toDateString()]))
        ->assertSuccessful()->assertSee('Renamed')->assertDontSee('Coordinator briefing');
});

it('keeps a college coordinator inside their own college', function () {
    $ict = College::create(['code' => 'CICT', 'name' => 'College of ICT', 'required_hours' => 486]);
    $cte = College::create(['code' => 'CTE', 'name' => 'College of Teacher Education', 'required_hours' => 600]);
    $bsit = Program::create(['code' => 'BSIT', 'name' => 'BS IT', 'college_id' => $ict->id]);
    $beed = Program::create(['code' => 'BEED', 'name' => 'BEEd', 'college_id' => $cte->id]);
    $mine   = makeStudent(['program_id' => $bsit->id]);
    $theirs = makeStudent(['program_id' => $beed->id]);
    $coord  = makeUser(UserRole::Coordinator, ['college_id' => $ict->id]);

    $foreign = ScheduleEvent::create(['title' => 'Other college', 'type' => 'visit', 'starts_at' => now()->addDay()->setTime(9, 0), 'student_id' => $theirs->id]);

    $this->actingAs($coord)->put(route('schedule.update', $foreign), eventForm())->assertNotFound();
    $this->actingAs($coord)->delete(route('schedule.destroy', $foreign))->assertNotFound();
    $this->actingAs($coord)->post(route('schedule.store'), eventForm(['student_id' => $theirs->id]))->assertSessionHasErrors('student_id');
    $this->actingAs($coord)->post(route('schedule.store'), eventForm(['student_id' => $mine->id]))->assertSessionHas('status');
});

it('warns, but still saves, when the student is already booked', function () {
    $coord   = makeUser(UserRole::Coordinator);
    $student = makeStudent();
    ScheduleEvent::create(['title' => 'Existing', 'type' => 'meeting', 'student_id' => $student->id,
        'starts_at' => now()->addDay()->setTime(9, 30), 'ends_at' => now()->addDay()->setTime(10, 30)]);

    $this->actingAs($coord)->post(route('schedule.store'), eventForm(['student_id' => $student->id]))
        ->assertSessionHas('status')->assertSessionHas('warning');
    expect(ScheduleEvent::count())->toBe(2);
});

it('shows weekend and early events instead of hiding them', function () {
    $coord = makeUser(UserRole::Coordinator);
    $sat   = today()->startOfWeek()->addDays(5);
    ScheduleEvent::create(['title' => 'Saturday orientation', 'type' => 'orientation', 'starts_at' => $sat->copy()->setTime(6, 30)]);

    $this->actingAs($coord)->get(route('schedule.index', ['week' => $sat->toDateString()]))
        ->assertSuccessful()->assertSee('Saturday orientation')->assertSee('Sat')->assertSee('6 AM');
});

it('keeps students and the administrator out of the schedule', function () {
    [$intern] = makeIntern();
    $this->actingAs($intern)->get(route('schedule.index'))->assertForbidden();
    $this->actingAs(makeUser(UserRole::Administrator))->post(route('schedule.store'), eventForm())->assertForbidden();
});
