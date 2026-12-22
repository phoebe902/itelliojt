<?php

namespace App\Support;

use App\Models\AttendanceLog;
use App\Models\Holiday;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Civil Service Form No. 48 (Daily Time Record), filled from a student's attendance logs.
 * Printed as the original and a duplicate side by side, like the official form.
 * Needs the TCPDF library: composer require tecnickcom/tcpdf
 */
class DtrPdf
{
    /** A full day is 8 working hours; anything less is undertime */
    public const DAY_HOURS = 8;

    public const REGULAR_HOURS = '8:00 AM - 5:00 PM';

    public static function filename(Student $s, Carbon $month): string
    {
        return \Illuminate\Support\Str::slug("dtr-{$s->student_number}-{$s->last_name}-" . $month->format('Y-m')) . '.pdf';
    }

    /** Only entries the company supervisor verified (and did not flag) go on the official DTR */
    public static function counts(AttendanceLog $log): bool
    {
        return $log->verified_at !== null && ! $log->is_flagged && $log->time_in !== null;
    }

    /**
     * One row per day of the month: the cells the form needs.
     * Weekends and holidays are marked and left blank, unless the intern worked that day with the supervisor's approval.
     *
     * @param  Collection<int, AttendanceLog>  $logs  logs of that month
     * @param  bool  $preview  true keeps unverified entries (flagged as such) for the on-screen preview; the PDF leaves them out
     * @return array{rows: array<int, array>, undertime_minutes: int}
     */
    public static function rows(Carbon $month, Collection $logs, bool $preview = false): array
    {
        $byDay = $logs->keyBy(fn (AttendanceLog $l) => $l->log_date->day);
        $rows  = [];
        $total = 0;
        $blank = ['note' => null, 'cells' => ['', '', '', ''], 'under' => ['', ''], 'state' => 'none', 'rest' => false];

        for ($d = 1; $d <= 31; $d++) {
            if ($d > $month->daysInMonth) {
                $rows[$d] = $blank;
                continue;
            }

            $date = $month->copy()->day($d);
            $rest = ! WorkCalendar::isWorkday($date);
            $log  = $byDay->get($d);
            $has  = $log && $log->time_in && $log->status !== 'absent';

            if ($has && ! $preview && ! self::counts($log)) {
                $has = false;   // not verified yet: stays off the official record
            }

            if (! $has) {
                $holiday = Holiday::nameOn($date);
                $note    = $holiday ? 'HOLIDAY - ' . $holiday : ($date->isWeekend() ? strtoupper($date->format('l')) : null);
                $rows[$d] = ['note' => $note] + $blank;
                continue;
            }

            [$amIn, $amOut, $pmIn, $pmOut] = self::split($log->time_in, $log->time_out);

            // Undertime only counts on regular duty days; working a rest day is extra
            $under = ['', ''];
            if ($log->time_out && ! $rest) {
                $missing = max(0, (int) round((self::DAY_HOURS - (float) $log->hours) * 60));
                if (self::counts($log)) {
                    $total += $missing;
                }
                $under = $missing ? [intdiv($missing, 60), $missing % 60] : ['', ''];
            }

            $rows[$d] = [
                'note'  => null,
                'cells' => [$amIn, $amOut, $pmIn, $pmOut],
                'under' => $under,
                'state' => $log->is_flagged ? 'flagged' : (self::counts($log) ? 'verified' : 'unverified'),
                'rest'  => $rest,
            ];
        }

        return ['rows' => $rows, 'undertime_minutes' => $total];
    }

    /**
     * One clock-in/clock-out pair becomes the form's A.M. and P.M. columns.
     * A day that runs past noon is shown with the usual 12:00 - 1:00 lunch break.
     *
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    public static function split(string $in, ?string $out): array
    {
        $t   = fn (string $v) => Carbon::parse($v);
        $fmt = fn (Carbon $c) => $c->format('g:i');
        $in  = $t($in);

        if (! $out) {
            return $in->hour >= 12 ? ['', '', $fmt($in), ''] : [$fmt($in), '', '', ''];
        }

        $out = $t($out);
        $noon = $in->copy()->setTime(12, 0);
        $one  = $in->copy()->setTime(13, 0);

        return match (true) {
            $in->gte($noon)  => ['', '', $fmt($in), $fmt($out)],
            $out->lte($noon) => [$fmt($in), $fmt($out), '', ''],
            $out->lte($one)  => [$fmt($in), '12:00', '', ''],
            default          => [$fmt($in), '12:00', '1:00', $fmt($out)],
        };
    }

    /** @param  int  $excluded  logged days left off because they are not verified yet */
    /** Name printed under "In Charge": what the intern typed on the DTR preview, else the company supervisor */
    public static function inCharge(Student $s, ?string $typed = null): string
    {
        $s->loadMissing('company');

        return trim((string) $typed) !== '' ? trim((string) $typed) : trim((string) ($s->company?->supervisor_name ?? ''));
    }

    public static function make(Student $s, Carbon $month, Collection $logs, int $excluded = 0, ?string $inCharge = null): string
    {
        $s->loadMissing('company');
        $inCharge = self::inCharge($s, $inCharge);
        $data = self::rows($month, $logs);

        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator(config('app.name'));
        $pdf->SetTitle('Daily Time Record - ' . $s->full_name . ' - ' . $month->format('F Y'));
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        $w = 87;
        foreach ([12, 12 + $w + 12] as $x) {
            self::copy($pdf, $x, 12, $w, $s, $month, $data, $inCharge);
        }

        $pdf->SetFont('dejavusans', 'I', 6);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetXY(12, 286);
        $pdf->Cell(186, 4, 'Only entries verified by the company supervisor are included.'
            . ($excluded ? " {$excluded} logged " . ($excluded === 1 ? 'day is' : 'days are') . ' not verified yet and not shown.' : ''), 0, 0, 'L');

        return $pdf->Output('dtr.pdf', 'S');
    }

    private static function copy(\TCPDF $pdf, float $x, float $y, float $w, Student $s, Carbon $month, array $data, string $inCharge = ''): void
    {
        $font = 'dejavusans';
        $pdf->SetLineWidth(0.2);
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetTextColor(0, 0, 0);

        $pdf->SetFont($font, 'I', 6.5);
        $pdf->SetXY($x, $y);
        $pdf->Cell($w, 4, 'Civil Service Form No. 48', 0, 1, 'L');
        $pdf->SetFont($font, 'B', 11);
        $pdf->SetX($x);
        $pdf->Cell($w, 6, 'DAILY TIME RECORD', 0, 1, 'C');
        $pdf->SetFont($font, '', 6);
        $pdf->SetX($x);
        $pdf->Cell($w, 3, '-----o0o-----', 0, 1, 'C');

        // Name
        $pdf->SetFont($font, 'B', 8.5);
        $pdf->SetXY($x, $y + 17);
        $pdf->Cell($w, 5, strtoupper($s->last_name . ', ' . $s->first_name), 'B', 1, 'C');
        $pdf->SetFont($font, '', 6.5);
        $pdf->SetX($x);
        $pdf->Cell($w, 3.5, '(Name)', 0, 1, 'C');

        // Month and official hours
        $pdf->SetFont($font, 'I', 7);
        $pdf->SetXY($x, $y + 28);
        $pdf->Cell(26, 5, 'For the month of', 0, 0, 'L');
        $pdf->SetFont($font, 'B', 8);
        $pdf->Cell($w - 26, 5, strtoupper($month->format('F Y')), 'B', 1, 'C');

        $pdf->SetFont($font, 'I', 6.5);
        $pdf->SetXY($x, $y + 34);
        $pdf->MultiCell(28, 7, "Official hours for\narrival and departure", 0, 'C');
        $pdf->SetFont($font, 'I', 6.5);
        $pdf->SetXY($x + 29, $y + 34);
        $pdf->Cell(15, 4.5, 'Regular days', 0, 0, 'R');
        $pdf->SetFont($font, '', 6.5);
        $pdf->Cell($w - 44, 4.5, DtrPdf::REGULAR_HOURS, 'B', 0, 'C');
        $pdf->SetFont($font, 'I', 6.5);
        $pdf->SetXY($x + 29, $y + 39);
        $pdf->Cell(15, 4.5, 'Saturdays', 0, 0, 'R');
        $pdf->Cell($w - 44, 4.5, '', 'B', 0, 'C');

        // Table
        $cw   = [11, 13.5, 13.5, 13.5, 13.5, 11, 10.5];   // day, am in/out, pm in/out, undertime h / min
        $ty   = $y + 47;
        $hh   = 4;
        $rh   = 4.5;

        $pdf->SetFont($font, 'B', 6.5);
        $pdf->SetXY($x, $ty);
        $pdf->Cell($cw[0], $hh * 2, 'Day', 1, 0, 'C');
        $pdf->Cell($cw[1] + $cw[2], $hh, 'A.M.', 1, 0, 'C');
        $pdf->Cell($cw[3] + $cw[4], $hh, 'P.M.', 1, 0, 'C');
        $pdf->Cell($cw[5] + $cw[6], $hh, 'Undertime', 1, 0, 'C');
        $pdf->SetXY($x + $cw[0], $ty + $hh);
        $pdf->SetFont($font, 'B', 5.5);
        foreach (['Arrival', 'Departure', 'Arrival', 'Departure', 'Hours', 'Minutes'] as $i => $label) {
            $pdf->Cell($cw[$i + 1], $hh, $label, 1, 0, 'C');
        }

        $py = $ty + $hh * 2;
        foreach ($data['rows'] as $day => $row) {
            $pdf->SetXY($x, $py);
            $pdf->SetFont($font, 'B', 6.5);
            $pdf->Cell($cw[0], $rh, (string) $day, 1, 0, 'C');
            $pdf->SetFont($font, '', 6.5);

            if ($row['note']) {
                $pdf->SetFont($font, 'I', 5.5);
                $pdf->SetTextColor(100, 100, 100);
                $pdf->Cell(array_sum(array_slice($cw, 1)), $rh, $row['note'], 1, 0, 'C');
                $pdf->SetTextColor(0, 0, 0);
            } else {
                foreach ($row['cells'] as $i => $v) {
                    $pdf->Cell($cw[$i + 1], $rh, $v, 1, 0, 'C');
                }
                $pdf->Cell($cw[5], $rh, (string) $row['under'][0], 1, 0, 'C');
                $pdf->Cell($cw[6], $rh, (string) $row['under'][1], 1, 0, 'C');
            }
            $py += $rh;
        }

        // Total
        $tm = $data['undertime_minutes'];
        $pdf->SetXY($x, $py);
        $pdf->SetFont($font, '', 6.5);
        $pdf->Cell(array_sum(array_slice($cw, 0, 5)), $rh, 'Total', 0, 0, 'R');
        $pdf->Cell($cw[5], $rh, $tm ? (string) intdiv($tm, 60) : '', 1, 0, 'C');
        $pdf->Cell($cw[6], $rh, $tm ? (string) ($tm % 60) : '', 1, 0, 'C');
        $py += $rh + 5;

        // Certification and verification
        $pdf->SetFont($font, 'I', 6);
        $pdf->SetXY($x, $py);
        $pdf->MultiCell($w, 3, 'I certify on my honor that the above is a true and correct report of the hours of work performed, record of which was made daily at the time of arrival and departure from office.', 0, 'L');

        $ly = $py + 16;
        $pdf->SetLineWidth(0.5);
        $pdf->Line($x, $ly, $x + $w, $ly);
        $pdf->SetLineWidth(0.2);

        $pdf->SetXY($x, $ly + 2);
        $pdf->MultiCell($w, 3, 'VERIFIED as to the prescribed office hours:', 0, 'L');

        $pdf->SetFont($font, 'B', 7);
        $pdf->SetXY($x, $ly + 12);
        $pdf->Cell($w, 4, strtoupper($inCharge), 0, 1, 'C');
        $pdf->Line($x, $ly + 16, $x + $w, $ly + 16);
        $pdf->SetFont($font, 'I', 6);
        $pdf->SetXY($x, $ly + 16.5);
        $pdf->Cell($w, 3, 'In Charge', 0, 0, 'C');
    }
}
