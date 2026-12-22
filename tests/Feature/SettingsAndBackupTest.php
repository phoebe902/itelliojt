<?php

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\Student;
use App\Support\Backup;
use Illuminate\Support\Facades\File;

afterEach(function () {
    collect(Backup::list())->each(fn ($b) => File::delete(Backup::dir() . '/' . $b['name']));
});

it('rejects settings where high risk is not below medium risk', function () {
    $coordinator = makeUser(UserRole::Coordinator);
    $payload = collect(config('risk_settings'))->collapse()->map(fn ($f) => $f['default'] ?? '')->all();
    $payload['risk_medium_coverage'] = 50;
    $payload['risk_high_coverage']   = 70;

    $this->actingAs($coordinator)->put(route('risk-settings.update'), $payload)->assertSessionHasErrors('risk_high_coverage');
});

it('keeps risk indicator settings to coordinators', function () {
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('risk-settings.edit'))->assertForbidden();
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('risk-settings.edit'))->assertSuccessful()->assertSee('Risk indicator settings');
});

it('saves valid settings', function () {
    $coordinator = makeUser(UserRole::Coordinator);
    $payload = collect(config('risk_settings'))->collapse()->map(fn ($f) => $f['default'] ?? '')->all();
    $payload['risk_late_count'] = 5;

    $this->actingAs($coordinator)->put(route('risk-settings.update'), $payload)->assertSessionHas('status');

    expect((int) Setting::get('risk_late_count'))->toBe(5);
});

it('restores data from a backup and takes a safety backup first', function () {
    $s    = makeStudent(['first_name' => 'Restorable']);
    $name = Backup::create('test');

    Student::query()->delete();
    expect(Student::count())->toBe(0);

    Backup::restore($name);

    expect(Student::where('first_name', 'Restorable')->exists())->toBeTrue()
        ->and(collect(Backup::list())->contains(fn ($b) => str_contains($b['name'], 'before-restore')))->toBeTrue();
});

it('refuses unsafe backup file names', function () {
    expect(Backup::path('../.env'))->toBeNull()
        ->and(Backup::path('backup-x.json.gz'))->toBeNull();   // does not exist
});

it('needs the typed word before restoring from the admin page', function () {
    $admin = makeUser(UserRole::Administrator);
    $name  = Backup::create('test');

    $this->actingAs($admin)->post(route('admin.backups.restore', $name), ['confirm' => 'yes'])->assertSessionHasErrors('confirm');
    $this->actingAs($admin)->post(route('admin.backups.restore', $name), ['confirm' => 'RESTORE'])->assertSessionHas('status');
});
