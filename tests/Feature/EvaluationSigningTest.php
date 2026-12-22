<?php

use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Support\EvaluationPdf;
use App\Support\Pnpki;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** A throw-away self-signed certificate packed as a .p12 string */
function testP12(string $password = 'secret', string $cn = 'Juan Dela Cruz'): string
{
    $key  = openssl_pkey_new(['private_key_bits' => 2048]);
    $csr  = openssl_csr_new(['commonName' => $cn, 'organizationName' => 'Test'], $key);
    $cert = openssl_csr_sign($csr, null, $key, 30);
    openssl_pkcs12_export($cert, $p12, $key, $password);

    return $p12;
}

function submittedEvaluation(): array
{
    $company    = makeCompany();
    $supervisor = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $student    = makeStudent(['company_id' => $company->id, 'rendered_hours' => 100]);
    $evaluation = Evaluation::create([
        'student_id' => $student->id, 'term' => 'midterm', 'status' => 'submitted', 'evaluator_name' => $supervisor->full_name,
        'ratings' => ['technical' => 5], 'recommendation' => 'yes', 'score' => 5.0, 'submitted_on' => today(),
    ]);

    return [$supervisor, $student, $evaluation];
}

it('reads a PNPKI certificate bundle', function () {
    config(['pnpki.issuer_match' => '']);

    $c = Pnpki::read(testP12(), 'secret');

    expect($c['name'])->toBe('Juan Dela Cruz')->and($c['serial'])->not->toBe('');
});

it('rejects a wrong password and non-PNPKI issuers', function () {
    config(['pnpki.issuer_match' => '']);
    expect(fn () => Pnpki::read(testP12(), 'nope'))->toThrow(RuntimeException::class);

    config(['pnpki.issuer_match' => 'PNPKI']);
    expect(fn () => Pnpki::read(testP12(), 'secret'))->toThrow(RuntimeException::class, 'PNPKI');
});

it('will not sign an evaluation that was not submitted yet', function () {
    [$supervisor, $student, $evaluation] = submittedEvaluation();
    $evaluation->update(['status' => 'pending']);

    $this->actingAs($supervisor)->postJson(route('supervisor.evaluations.sign', $student), [
        'certificate' => UploadedFile::fake()->createWithContent('me.p12', testP12()),
        'password'    => 'secret',
        'confirm'     => '1',
    ])->assertStatus(422);
});

it('requires the confirmation box and a .p12 file', function () {
    [$supervisor, $student] = submittedEvaluation();

    $this->actingAs($supervisor)->postJson(route('supervisor.evaluations.sign', $student), [
        'certificate' => UploadedFile::fake()->createWithContent('me.p12', testP12()), 'password' => 'secret',
    ])->assertStatus(422);

    $this->actingAs($supervisor)->postJson(route('supervisor.evaluations.sign', $student), [
        'certificate' => UploadedFile::fake()->createWithContent('me.txt', 'x'), 'password' => 'secret', 'confirm' => '1',
    ])->assertStatus(422);
});

it('keeps other companies away from signing and exporting', function () {
    [, $student] = submittedEvaluation();
    $other = makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]);

    $this->actingAs($other)->get(route('supervisor.evaluations.pdf', $student))->assertForbidden();
    $this->actingAs($other)->postJson(route('supervisor.evaluations.sign', $student), [])->assertForbidden();
});

it('signs the evaluation and stores a private signed PDF', function () {
    if (! EvaluationPdf::available()) {
        $this->markTestSkipped('Run: composer require tecnickcom/tcpdf');
    }

    Storage::fake('local');
    config(['pnpki.issuer_match' => '']);
    [$supervisor, $student, $evaluation] = submittedEvaluation();

    $this->actingAs($supervisor)->postJson(route('supervisor.evaluations.sign', $student), [
        'certificate' => UploadedFile::fake()->createWithContent('me.p12', testP12()),
        'password'    => 'secret',
        'confirm'     => '1',
    ])->assertOk()->assertJson(['signed' => true, 'signer' => 'Juan Dela Cruz']);

    $evaluation->refresh();
    $bytes = Storage::disk('local')->get($evaluation->signed_pdf_path);

    expect($evaluation->isSigned())->toBeTrue()
        ->and(str_starts_with($bytes, '%PDF'))->toBeTrue()
        ->and(str_contains($bytes, '/ByteRange'))->toBeTrue()
        ->and($evaluation->signed_pdf_sha256)->toBe(hash('sha256', $bytes));

    // A signed evaluation cannot be signed twice
    $this->actingAs($supervisor)->postJson(route('supervisor.evaluations.sign', $student), [
        'certificate' => UploadedFile::fake()->createWithContent('me.p12', testP12()), 'password' => 'secret', 'confirm' => '1',
    ])->assertStatus(422);
});

it('serves the signed PDF to staff, the company and the intern it belongs to, but not to another intern', function () {
    Storage::fake('local');
    [$supervisor, $student, $evaluation] = submittedEvaluation();
    Storage::disk('local')->put("evaluations/{$student->id}/e.pdf", '%PDF-1.4 test');
    $evaluation->update(['signed_pdf_path' => "evaluations/{$student->id}/e.pdf"]);

    $url = route('files.show', ['evaluation', $evaluation->id]);
    $this->actingAs($supervisor)->get($url)->assertSuccessful();
    $this->actingAs(makeUser(UserRole::Coordinator))->get($url)->assertSuccessful();
    $this->actingAs(makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]))->get($url)->assertForbidden();

    $intern = makeUser(UserRole::Student, ['student_number' => $student->student_number]);
    $this->actingAs($intern)->get($url)->assertSuccessful();

    [$otherIntern] = makeIntern();
    $this->actingAs($otherIntern)->get($url)->assertForbidden();
});

it('lets an intern review only their own submitted evaluations', function () {
    [$supervisor, $student] = submittedEvaluation();   // submitted evaluation for $student
    $intern = makeUser(UserRole::Student, ['student_number' => $student->student_number]);

    Evaluation::where('student_id', $student->id)->update(['comment' => 'Reliable and quick to learn.']);

    $this->actingAs($intern)->get(route('student.evaluations.index'))
        ->assertSuccessful()->assertSee('Reliable and quick to learn.');

    // Another intern sees none of it
    [$other] = makeIntern();
    $this->actingAs($other)->get(route('student.evaluations.index'))
        ->assertSuccessful()->assertDontSee('Reliable and quick to learn.');

    // Drafts stay hidden from the intern
    Evaluation::where('student_id', $student->id)->update(['status' => 'pending']);
    $this->actingAs($intern)->get(route('student.evaluations.index'))->assertDontSee('Reliable and quick to learn.');
});

it('lets the administrator view the oversight pages but not the scheduling tools', function () {
    $admin = makeUser(UserRole::Administrator);

    foreach (['placements.index', 'requirements.index', 'monitoring.index', 'plans.index', 'reports.index', 'evaluations.index', 'completion.index', 'analytics.index'] as $route) {
        $this->actingAs($admin)->get(route($route))->assertSuccessful();
    }

    $this->actingAs($admin)->get(route('schedule.index'))->assertForbidden();
});
