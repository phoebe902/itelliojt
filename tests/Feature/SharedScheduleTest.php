<?php

use App\Enums\UserRole;
use App\Models\College;
use App\Models\Program;
use App\Models\ScheduleEvent;

function shareSetup(): array
{
    $cict = College::create(['code' => 'CICT', 'name' => 'College of ICT', 'required_hours' => 486]);
    $coe  = College::create(['code' => 'COE', 'name' => 'College of Education', 'required_hours' => 540]);
    $bsit = Program::create(['college_id' => $cict->id, 'code' => 'BSIT', 'name' => 'BS Information Technology']);
    $bscs = Program::create(['college_id' => $cict->id, 'code' => 'BSCS', 'name' => 'BS Computer Science']);
    $beed = Program::create(['college_id' => $coe->id, 'code' => 'BEED', 'name' => 'BS Elementary Education']);

    $itFaculty = makeUser(UserRole::FacultySupervisor);  $itFaculty->programs()->attach($bsit);
    $csFaculty = makeUser(UserRole::FacultySupervisor);  $csFaculty->programs()->attach($bscs);
    $edFaculty = makeUser(UserRole::FacultySupervisor);  $edFaculty->programs()->attach($beed);

    return [
        'coord' => makeUser(UserRole::Coordinator, ['college_id' => $cict->id]),
        'coe'   => $coe, 'bsit' => $bsit, 'bscs' => $bscs,
        'it' => $itFaculty, 'cs' => $csFaculty, 'ed' => $edFaculty,
    ];
}

function postEvent($test, $user, array $extra = [])
{
    return $test->actingAs($user)->post(route('schedule.store'), array_merge([
        'title' => 'Pre-departure orientation', 'type' => 'orientation',
        'date' => now()->addDays(2)->toDateString(), 'start_time' => '09:00', 'end_time' => '11:00',
    ], $extra))->assertSessionHasNoErrors();
}

function weekOf(): array
{
    return ['week' => ScheduleEvent::firstOrFail()->starts_at->toDateString()];
}

it('shows a shared coordinator event on the calendars of the faculty in that college only', function () {
    ['coord' => $coord, 'it' => $it, 'cs' => $cs, 'ed' => $ed] = shareSetup();

    postEvent($this, $coord, ['share' => 1]);

    expect(ScheduleEvent::first()->shared)->toBeTrue();
    foreach ([$it, $cs] as $f) {
        $this->actingAs($f)->get(route('schedule.index', weekOf()))->assertOk()->assertSee('Pre-departure orientation');
    }
    $this->actingAs($ed)->get(route('schedule.index', weekOf()))->assertOk()->assertDontSee('Pre-departure orientation');
});

it('can be limited to one program', function () {
    ['coord' => $coord, 'bsit' => $bsit, 'it' => $it, 'cs' => $cs] = shareSetup();

    postEvent($this, $coord, ['share' => 1, 'program_id' => $bsit->id]);

    $this->actingAs($it)->get(route('schedule.index', weekOf()))->assertSee('Pre-departure orientation');
    $this->actingAs($cs)->get(route('schedule.index', weekOf()))->assertDontSee('Pre-departure orientation');
});

it('stays private to the coordinator unless shared', function () {
    ['coord' => $coord, 'it' => $it] = shareSetup();

    postEvent($this, $coord);

    expect(ScheduleEvent::first()->shared)->toBeFalse();
    $this->actingAs($it)->get(route('schedule.index', weekOf()))->assertDontSee('Pre-departure orientation');
});

it('keeps another college coordinator from seeing it, and refuses programs from another college', function () {
    ['coord' => $coord, 'coe' => $coe] = shareSetup();
    $other   = makeUser(UserRole::Coordinator, ['college_id' => $coe->id]);
    $foreign = Program::where('college_id', $coe->id)->first();

    $this->actingAs($coord)->post(route('schedule.store'), [
        'title' => 'X', 'type' => 'meeting', 'date' => now()->addDay()->toDateString(), 'start_time' => '10:00', 'share' => 1, 'program_id' => $foreign->id,
    ])->assertSessionHasErrors('program_id');

    postEvent($this, $coord, ['share' => 1]);
    $this->actingAs($other)->get(route('schedule.index', weekOf()))->assertOk()->assertDontSee('Pre-departure orientation');
});

it('lets faculty see a shared event but not change it, and not share their own', function () {
    ['coord' => $coord, 'it' => $it] = shareSetup();
    postEvent($this, $coord, ['share' => 1]);
    $event = ScheduleEvent::first();

    $this->actingAs($it)->delete(route('schedule.destroy', $event))->assertForbidden();

    postEvent($this, $it, ['title' => 'My own', 'share' => 1]);
    expect(ScheduleEvent::where('title', 'My own')->first()->shared)->toBeFalse();
});

it('lets the coordinator change what an event is shared with', function () {
    ['coord' => $coord, 'it' => $it] = shareSetup();
    postEvent($this, $coord, ['share' => 1]);
    $event = ScheduleEvent::first();

    $this->actingAs($coord)->put(route('schedule.update', $event), [
        'title' => 'Pre-departure orientation', 'type' => 'orientation', 'date' => $event->starts_at->toDateString(), 'start_time' => '09:00',
    ])->assertSessionHasNoErrors();

    expect($event->fresh()->shared)->toBeFalse();
    $this->actingAs($it)->get(route('schedule.index', ['week' => $event->starts_at->toDateString()]))->assertDontSee('Pre-departure orientation');
});
