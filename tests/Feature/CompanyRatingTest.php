<?php

use App\Enums\UserRole;
use App\Models\CompanyRating;

it('lets a placed intern rate their company and keeps the average up to date', function () {
    $company = makeCompany();
    [$a, $sa] = makeIntern(['company_id' => $company->id]);
    [$b, $sb] = makeIntern(['company_id' => $company->id]);

    $this->actingAs($a)->post(route('student.company-rating.store'), ['score' => 5, 'comment' => 'Great mentors'])->assertRedirect();
    $this->actingAs($b)->post(route('student.company-rating.store'), ['score' => 4])->assertRedirect();

    expect($company->fresh()->rating)->toBe('4.5')->and(CompanyRating::count())->toBe(2);

    // rating again edits the same row instead of adding another
    $this->actingAs($a)->post(route('student.company-rating.store'), ['score' => 3])->assertRedirect();
    expect(CompanyRating::count())->toBe(2)->and($company->fresh()->rating)->toBe('3.5');
});

it('rejects bad scores and interns without a company', function () {
    [$placed] = makeIntern(['company_id' => makeCompany()->id]);
    $this->actingAs($placed)->post(route('student.company-rating.store'), ['score' => 6])->assertSessionHasErrors('score');
    $this->actingAs($placed)->post(route('student.company-rating.store'), [])->assertSessionHasErrors('score');

    [$unplaced] = makeIntern();
    $this->actingAs($unplaced)->post(route('student.company-rating.store'), ['score' => 5])->assertForbidden();
});

it('shows the rating form to the intern and the anonymous comments to staff', function () {
    $company = makeCompany(['name' => 'Acme Labs']);
    [$intern, $student] = makeIntern(['company_id' => $company->id, 'first_name' => 'Secretname']);
    CompanyRating::create(['company_id' => $company->id, 'student_id' => $student->id, 'score' => 4, 'comment' => 'Helpful team']);

    $this->actingAs($intern)->get(route('student.evaluations.index'))->assertOk()->assertSee('Rate Acme Labs');

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('companies.ratings', $company))
        ->assertOk()->assertSee('Helpful team')->assertDontSee('Secretname');

    $this->actingAs($intern)->get(route('companies.ratings', $company))->assertForbidden();
});

it('asks before signing out', function () {
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('dashboard'))->assertOk()->assertSee('Sign out?');
});

it('only offers industries that have partners in the chosen college, so a pick never comes back empty', function () {
    $cict = \App\Models\College::create(['code' => 'CICT', 'name' => 'College of ICT', 'required_hours' => 486]);
    $coe  = \App\Models\College::create(['code' => 'COE', 'name' => 'College of Education', 'required_hours' => 540]);
    $a = makeCompany(['name' => 'Soft Co', 'industry' => 'Software']);
    $b = makeCompany(['name' => 'School Co', 'industry' => 'Education']);
    $a->colleges()->attach($cict->id);
    $b->colleges()->attach($coe->id);

    $page = $this->actingAs(makeUser(UserRole::Administrator))->get(route('companies.index', ['college' => $cict->id]))->assertOk();
    $page->assertSee('Software')->assertDontSee('School Co');
    expect($page->viewData('industries')->all())->toBe(['Software']);

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('companies.index', ['college' => $cict->id, 'industry' => 'Software']))
        ->assertOk()->assertSee('Soft Co');
});

it('seeds historical ratings from earlier batches that students of this semester can read', function () {
    $company = makeCompany(['name' => 'Acme Labs']);
    (new \Database\Seeders\HistoricalRatingSeeder)->run();

    $ratings = \App\Models\CompanyRating::where('company_id', $company->id)->get();
    expect($ratings->count())->toBeBetween(4, 8)
        ->and($ratings->pluck('student_id')->filter()->all())->toBe([])                       // no student account behind them
        ->and($ratings->pluck('batch')->unique()->sort()->values()->all())->toBe(collect(\Database\Seeders\HistoricalRatingSeeder::batches())->sort()->values()->all())
        ->and((float) $company->fresh()->rating)->toBe(round((float) $ratings->avg('score'), 1));

    // a student of this semester gets the count and the previous batches' comments with the company
    [$intern] = makeIntern();
    $row = collect($this->actingAs($intern)->get(route('student.companies.index'))->assertOk()->viewData('companies'))->firstWhere('id', $company->id);

    expect($row['ratingCount'])->toBe($ratings->count())
        ->and($row['reviews'])->not->toBeEmpty()
        ->and($row['reviews'][0])->toHaveKeys(['score', 'comment', 'when']);
});

it('replaces the historical ratings when run again and keeps ratings given by current students', function () {
    $company = makeCompany();
    [$intern, $student] = makeIntern(['company_id' => $company->id]);
    $this->actingAs($intern)->post(route('student.company-rating.store'), ['score' => 5, 'comment' => 'Mine'])->assertRedirect();

    (new \Database\Seeders\HistoricalRatingSeeder)->run();
    $first = \App\Models\CompanyRating::whereNull('student_id')->count();
    (new \Database\Seeders\HistoricalRatingSeeder)->run();

    expect(\App\Models\CompanyRating::whereNull('student_id')->count())->toBe($first)
        ->and(\App\Models\CompanyRating::where('student_id', $student->id)->value('comment'))->toBe('Mine');
});

it('shows the batch on the staff ratings page', function () {
    $company = makeCompany();
    (new \Database\Seeders\HistoricalRatingSeeder)->run();

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('companies.ratings', $company))->assertOk()
        ->assertSee(\Database\Seeders\HistoricalRatingSeeder::batches()[0] . ' batch');
});
