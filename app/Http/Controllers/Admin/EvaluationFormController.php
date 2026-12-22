<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Setting;
use App\Support\EvaluationCriteria;
use Illuminate\Http\Request;

/** The coordinator edits the sections and rows of the company supervisor's evaluation form */
class EvaluationFormController extends Controller
{
    public function edit()
    {
        $old = old('sections');

        return view('admin.evaluation-form.edit', [
            'sections'   => is_array($old) ? array_values($old) : EvaluationCriteria::form(),
            'customized' => EvaluationCriteria::isCustomized(),
            'maxSections' => EvaluationCriteria::MAX_SECTIONS,
            'maxItems'    => EvaluationCriteria::MAX_ITEMS,
            'inUse'       => Evaluation::withoutGlobalScopes()->where('status', '!=', 'pending')->count(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'sections'                 => ['required', 'array', 'min:1', 'max:' . EvaluationCriteria::MAX_SECTIONS],
            'sections.*.key'           => ['nullable', 'string', 'max:41'],
            'sections.*.label'         => ['nullable', 'string', 'max:60'],
            'sections.*.column'        => ['nullable', 'string', 'max:40'],
            'sections.*.weight'        => ['nullable', 'integer', 'between:1,100'],
            'sections.*.items'         => ['nullable', 'array', 'max:' . EvaluationCriteria::MAX_ITEMS],
            'sections.*.items.*.key'   => ['nullable', 'string', 'max:41'],
            'sections.*.items.*.label' => ['nullable', 'string', 'max:200'],
        ], [
            'sections.*.weight.between'  => 'Each section weight must be between 1 and 100.',
            'sections.*.weight.integer'  => 'Each section weight must be a whole number.',
            'sections.*.items.max'       => 'A section can have at most ' . EvaluationCriteria::MAX_ITEMS . ' rows.',
            'sections.*.label.max'       => 'A section name can be at most 60 characters.',
            'sections.*.items.*.label.max' => 'A row can be at most 200 characters.',
        ]);

        $new = EvaluationCriteria::normalize($data['sections']);

        if (! $new) {
            return back()->withInput()->withErrors(['sections' => 'Add at least one section with a name and at least one row.']);
        }

        $total = array_sum(array_column($new, 'weight'));
        if ($total !== 100) {
            return back()->withInput()->withErrors(['sections' => "The section weights must add up to 100% (they add up to {$total}% now)."]);
        }

        $old = EvaluationCriteria::form();
        if ($new === $old) {
            return back()->with('status', 'No changes to save.');
        }

        $this->freezeExisting($old);
        Setting::set('evaluation_form', json_encode($new));

        return back()->with('status', 'Evaluation form saved. Evaluations already submitted keep the form they were filled in with.');
    }

    public function reset()
    {
        $old = EvaluationCriteria::form();

        if ($old !== EvaluationCriteria::defaultForm()) {
            $this->freezeExisting($old);
            Setting::set('evaluation_form', json_encode(EvaluationCriteria::defaultForm()));
        }

        return redirect()->route('evaluation-form.edit')->with('status', 'The evaluation form is back to the ITIP-3 layout.');
    }

    /**
     * Before the form changes, attach the old form to every evaluation that already has ratings but no copy of its
     * own (evaluations made before this page existed), so they still read and print the way they were filled in.
     */
    private function freezeExisting(array $form): void
    {
        Evaluation::withoutGlobalScopes()->whereNotNull('ratings')->chunkById(200, function ($evaluations) use ($form) {
            foreach ($evaluations as $e) {
                if (! empty($e->ratings) && empty($e->details['form'])) {
                    $e->details = array_merge($e->details ?? [], ['form' => $form]);
                    $e->saveQuietly();
                }
            }
        });
    }
}
