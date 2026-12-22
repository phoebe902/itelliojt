<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

/** Risk indicator settings: what counts as medium or high risk, and how much each signal adds. Coordinators only. */
class RiskSettingController extends Controller
{
    public function edit()
    {
        $groups = config('risk_settings');
        $values = [];

        foreach ($groups as $fields) {
            foreach ($fields as $key => $field) {
                $values[$key] = Setting::get($key, $field['default'] ?? null);
            }
        }

        return view('coordinator.risk.edit', compact('groups', 'values'));
    }

    public function update(Request $request)
    {
        $fields = collect(config('risk_settings'))->collapse();

        $rules = $fields->map(fn ($f) => match ($f['type']) {
            'number' => ['required', 'integer', 'min:' . ($f['min'] ?? 0), 'max:' . ($f['max'] ?? 100000)],
            'toggle' => ['boolean'],
            default  => ['nullable', 'string', 'max:150'],
        })->all();

        $data = $request->validate($rules);

        if ((int) $data['risk_high_coverage'] >= (int) $data['risk_medium_coverage']) {
            return back()->withErrors(['risk_high_coverage' => 'The high-risk value must be lower than the medium-risk value.'])->withInput();
        }

        foreach ($fields as $key => $field) {
            Setting::set($key, $field['type'] === 'toggle' ? ($request->boolean($key) ? '1' : '0') : ($data[$key] ?? null));
        }

        return back()->with('status', 'Risk indicator settings saved.');
    }
}
