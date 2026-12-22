<?php

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Evaluation;
use App\Models\Placement;
use App\Models\Setting;
use App\Models\User;
use App\Models\WeeklyTask;
use App\Notifications\DailyReminder;
use App\Support\ReminderBuilder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/** A faculty supervisor with one high-risk, placed intern: enough for a reminder */
function facultyWithRiskyIntern(): User
{
    $faculty = makeUser(UserRole::FacultySupervisor);
    makeStudent(['faculty_id' => $faculty->id, 'company_id' => makeCompany()->id, 'risk_level' => 'high']);

    return $faculty;
}

it('gives faculty supervisors and administrators reminders too', function () {
    $faculty = facultyWithRiskyIntern();
    makeUser(UserRole::Coordinator, ['status' => 'pending']);   // an account waiting for approval

    $facultyLines = collect(ReminderBuilder::for($faculty))->pluck('text')->implode(' | ');
    expect($facultyLines)->toContain('at high risk')->toContain('no monitoring report in 14 days');

    $adminLines = collect(ReminderBuilder::for(makeUser(UserRole::Administrator)))->pluck('text')->implode(' | ');
    expect($adminLines)->toContain('waiting for approval');
});

it('emails every role that has something to act on and records the run', function () {
    Notification::fake();
    Setting::set('email_reminders', '1');

    $faculty = facultyWithRiskyIntern();
    $admin   = makeUser(UserRole::Administrator);
    makeUser(UserRole::Coordinator, ['status' => 'pending']);
    $nothing = makeUser(UserRole::FacultySupervisor);   // no interns: nothing to say, so no email

    $this->artisan('ojt:send-reminders')->assertSuccessful();

    Notification::assertSentTo($faculty, DailyReminder::class);
    Notification::assertSentTo($admin, DailyReminder::class);
    Notification::assertNotSentTo($nothing, DailyReminder::class);
    expect(Cache::get('reminders.last_run'))->not->toBeNull();
});

it('sends the daily reminders by itself when no scheduler is running', function () {
    Notification::fake();
    Setting::set('email_reminders', '1');
    $faculty = facultyWithRiskyIntern();

    $this->travelTo(today()->setTime(7, 0));
    $this->get(route('login'));
    Notification::assertNothingSent();                         // too early

    $this->travelTo(today()->setTime(8, 0));
    $this->get(route('login'));
    Notification::assertSentToTimes($faculty, DailyReminder::class, 1);

    $this->get(route('login'));                                // already done today
    Notification::assertSentToTimes($faculty, DailyReminder::class, 1);
});

it('leaves the daily run alone when the scheduler already did it', function () {
    Notification::fake();
    Setting::set('email_reminders', '1');
    facultyWithRiskyIntern();
    Cache::forever('reminders.last_run', now()->toIso8601String());

    $this->travelTo(today()->setTime(9, 0));
    $this->get(route('login'));

    Notification::assertNothingSent();
});

it('sends nothing from the fallback while reminders are switched off', function () {
    Notification::fake();
    facultyWithRiskyIntern();

    $this->travelTo(today()->setTime(9, 0));
    $this->get(route('login'));

    Notification::assertNothingSent();
});

it('shows the administrator why emails might not arrive and lets them test', function () {
    Notification::fake();
    config(['mail.default' => 'log']);
    $admin = makeUser(UserRole::Administrator);

    $this->actingAs($admin)->get(route('admin.settings.edit'))
        ->assertSuccessful()->assertSee('Notification emails')->assertSee('MAIL_MAILER=log')->assertSee('Reminders have not run yet');

    $this->actingAs($admin)->post(route('admin.settings.test-email'))
        ->assertSessionHas('status', fn ($m) => str_contains($m, 'storage/logs/laravel.log'));
    Notification::assertSentTo($admin, DailyReminder::class);

    $this->actingAs(makeUser(UserRole::Coordinator))->post(route('admin.settings.test-email'))->assertForbidden();
    $this->actingAs(makeUser(UserRole::Coordinator))->post(route('admin.settings.send-reminders'))->assertForbidden();
});

it('lets the administrator send the reminders now', function () {
    Notification::fake();
    $faculty = facultyWithRiskyIntern();

    $this->actingAs(makeUser(UserRole::Administrator))->post(route('admin.settings.send-reminders'))
        ->assertSessionHas('status', fn ($m) => str_contains($m, 'Emailed'));

    Notification::assertSentTo($faculty, DailyReminder::class);
});

it('has a working email switch on the notification pages instead of decorative toggles', function () {
    [$intern] = makeIntern();

    $this->actingAs($intern)->get(route('student.notifications.index'))
        ->assertSuccessful()->assertSee('Email me when something is due or waiting')->assertDontSee('In-app notifications');
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('coordinator.notifications.index'))
        ->assertSuccessful()->assertSee('Email me when something is due or waiting');

    $this->actingAs($intern)->put(route('account.email.update'), ['email_reminders' => '0']);
    expect($intern->fresh()->email_reminders)->toBeFalse();
    $this->actingAs($intern)->put(route('account.email.update'), ['email_reminders' => '1']);
    expect($intern->fresh()->email_reminders)->toBeTrue();
});

it('tells an intern about their placement, application, new task and evaluation', function () {
    $company = makeCompany(['name' => 'Globex Corporation']);
    [$intern, $student] = makeIntern();

    Placement::create(['student_id' => $student->id, 'company_id' => $company->id, 'start_date' => today(), 'status' => 'active']);
    Application::create(['student_id' => $student->id, 'company_id' => $company->id, 'status' => 'approved', 'decided_at' => now()]);
    WeeklyTask::create(['student_id' => $student->id, 'week_no' => 1, 'title' => 'Set up the dev environment', 'body' => 'Follow the guide.',
        'starts_on' => today(), 'due_on' => today()->addDays(6), 'status' => 'upcoming', 'proof_type' => 'file_or_link']);
    Evaluation::create(['student_id' => $student->id, 'term' => 'midterm', 'status' => 'submitted', 'score' => 4.0, 'submitted_on' => today(), 'due_on' => today()]);

    $this->actingAs($intern)->get(route('student.notifications.index'))
        ->assertSuccessful()
        ->assertSee('You were placed at Globex Corporation')
        ->assertSee('Globex Corporation accepted your application')
        ->assertSee('New task assigned: Week 1')
        ->assertSee('Your midterm evaluation is available');

    // the bell gets the same items, with a link to open
    $this->actingAs($intern)->getJson(route('student.notifications.index'))
        ->assertOk()->assertJsonPath('items.0.href', fn ($href) => is_string($href));
});

it('tells a company supervisor about a new intern', function () {
    $company    = makeCompany();
    $supervisor = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $student    = makeStudent(['first_name' => 'Newly', 'last_name' => 'Placed', 'company_id' => $company->id]);
    Placement::create(['student_id' => $student->id, 'company_id' => $company->id, 'start_date' => today(), 'status' => 'active']);

    $this->actingAs($supervisor)->get(route('inbox.index'))->assertSuccessful()->assertSee('Newly Placed was placed with your company');
});

it('answers the notification bell for every role', function () {
    [$intern] = makeIntern();
    $company = makeCompany();

    $cases = [
        [$intern, 'student.notifications.index'],
        [makeUser(UserRole::Coordinator), 'coordinator.notifications.index'],
        [makeUser(UserRole::FacultySupervisor), 'inbox.index'],
        [makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]), 'inbox.index'],
        [makeUser(UserRole::Administrator), 'inbox.index'],
    ];

    foreach ($cases as [$user, $route]) {
        $this->actingAs($user)->getJson(route($route))->assertOk()->assertJsonStructure(['items']);
        $this->actingAs($user)->get(route($route))->assertOk();
    }
});
