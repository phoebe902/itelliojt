<?php

namespace Database\Seeders;

use App\Models\Requirement;
use Illuminate\Database\Seeder;

/**
 * The OJT requirement list: what every intern has to submit before, during and after OJT.
 * This is setup data (rules), not activity, so it survives a fresh start. Safe to run more than once.
 * CoordinatorSeeder uses the same list for the demo data.
 */
class RequirementSeeder extends Seeder
{
    /** phase, type, recurrence, name, description */
    public const DEFINITIONS = [
            // phase, type, recurrence, name, description
            ['before', 'document', 'none', "Parent's / Guardian's Consent (Notarized)", null],
            ['before', 'document', 'none', 'Internship Agreement (between student and HTE; Notarized)', null],
            ['before', 'document', 'none', 'Signed Internship Plan', null],
            ['before', 'document', 'none', 'Certification of Fitness to Work ("medical")', null],
            ['before', 'document', 'none', 'COVID-19 Vaccination Card', 'Must show at least 2 doses (only 1 if J&J).'],
            ['before', 'document', 'none', 'Group Insurance, PhilHealth ID or MDR',
                'Group insurance (ML / GCash / Palawan, etc.) OR PhilHealth ID or MDR if the OJT location is outside your home city/municipality.'],
            ['before', 'participation', 'none', 'Pre-departure Orientation Seminar (PDOS)', 'Participation in the PDOS, confirmed by the coordinator.'],
            ['during', 'document', 'monthly', 'DTR (Daily Time Record)',
                'Signed DTR for the month. Submit on or before the first Wednesday of the following month (a January DTR is due on the first Wednesday of February).'],
            ['during', 'document', 'weekly', 'Weekly report',
                'Weekly report in the official format. Submit every Wednesday of the following week.'],
            ['after', 'received', 'none', "HTE Evaluation of Student's Performance",
                'Emailed or sent by courier by the HTE directly to the Practicum Instructor / Practicum Coordinator / SICT Dean. Record it here once received.'],
            ['after', 'document', 'none', 'Notarized Certificate of Completion (CoC)', 'Facilitated by the HTE.'],
            ['after', 'document', 'none', 'Final (Narrative) Report', null],
    ];

    public function run(): void
    {
        foreach (self::DEFINITIONS as $i => $d) {
            Requirement::updateOrCreate(
                ['phase' => $d[0], 'name' => $d[3]],
                ['type' => $d[1], 'recurrence' => $d[2], 'description' => $d[4], 'is_required' => true, 'sort_order' => $i],
            );
        }
    }
}
