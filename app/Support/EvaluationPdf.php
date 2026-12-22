<?php

namespace App\Support;

use App\Enums\EvaluationStatus;
use App\Models\Evaluation;
use Illuminate\Support\Str;

/**
 * Builds the printable evaluation form as a PDF, and can sign it with a PNPKI certificate.
 * Needs the TCPDF library: composer require tecnickcom/tcpdf
 */
class EvaluationPdf
{
    public static function available(): bool
    {
        return class_exists(\TCPDF::class);
    }

    public static function filename(Evaluation $e, bool $signed = false): string
    {
        $s = $e->student;

        return Str::slug("evaluation-{$e->term}-{$s->student_number}-{$s->last_name}") . ($signed ? '-signed' : '') . '.pdf';
    }

    /**
     * @param  array|null  $signer  the array returned by Pnpki::read(); null makes an unsigned copy
     * @return string the PDF file contents
     */
    public static function make(Evaluation $e, ?array $signer = null): string
    {
        $e->loadMissing('student.program', 'student.company');
        $s        = $e->student;
        $isDraft  = $e->status === EvaluationStatus::Pending;
        $esc      = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $ratings  = $e->ratings ?? [];
        $d        = $e->details ?? [];
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator(config('app.name'));
        $pdf->SetAuthor($e->evaluator_name ?: config('app.name'));
        $pdf->SetTitle('OJT evaluation - ' . $s->full_name);
        $pdf->setPrintHeader(false);
        $pdf->SetMargins(14, 14, 14);
        $pdf->SetAutoPageBreak(true, 22);
        $pdf->SetFont('dejavusans', '', 9);
        $pdf->AddPage();

        $company = $s->company;
        $cell    = 'border-color:#94a3b8;';

        $form        = EvaluationCriteria::formFor($e);
        $sectionHtml = '';
        foreach ($form as $sec) {
            $sKey = $sec['key'];
            $rows = '';
            foreach ($sec['items'] as $item) {
                $key   = $item['key'];
                $label = $item['label'];
                $outcome = $d['outcomes'][$key] ?? null;
                $rows .= '<tr>'
                    . '<td width="38%">' . $esc($label) . '</td>'
                    . '<td width="14%" align="center">' . $esc($d['periods'][$key] ?? '') . '</td>'
                    . '<td width="26%" align="center">' . $esc(EvaluationCriteria::OUTCOMES[$outcome] ?? '') . '</td>'
                    . '<td width="22%" align="center">' . $esc($ratings[$key] ?? ($outcome === 'na' ? '—' : '')) . '</td>'
                    . '</tr>';
            }
            $avg = EvaluationCriteria::sectionAverage($sKey, $ratings, $form);
            $sectionHtml .= '<br><b>' . $esc(strtoupper($sec['label'])) . ' (' . $sec['weight'] . '%)</b>
            <table cellpadding="4" border="1" style="' . $cell . 'font-size:8pt;">
              <tr style="background-color:#e2e8f0;">
                <th width="38%"><b>' . $esc($sec['column']) . '</b></th><th width="14%" align="center"><b>Period</b></th>
                <th width="26%" align="center"><b>Student Outcomes<br>(Skilled, Passed, Not Suited, N/A)</b></th>
                <th width="22%" align="center"><b>Ratings<br>(5 - highest, 1 - lowest)</b></th>
              </tr>' . $rows . '
              <tr><td colspan="3" align="right"><b>Average Rating:</b></td><td align="center"><b>' . $esc($avg ?? '') . '</b></td></tr>
            </table>
            <b style="font-size:8pt;">Comment(s):</b> <span style="font-size:8pt;">' . nl2br($esc($d['comments'][$sKey] ?? '')) . '</span><br>';
        }

        $suit = '';
        foreach (EvaluationCriteria::SUITABILITY as $k => $label) {
            $suit .= ($k === ($d['suitability'] ?? null) ? '[X] ' : '[&nbsp;&nbsp;] ') . $esc($label) . '&nbsp;&nbsp;&nbsp;';
        }
        $hire = '';
        foreach (EvaluationCriteria::HIRE as $k => $label) {
            $hire .= ($k === $e->recommendation ? '[X] ' : '[&nbsp;&nbsp;] ') . $esc($label) . '&nbsp;&nbsp;&nbsp;';
        }

        $html = '
        <table cellpadding="3" border="1" style="' . $cell . '">
          <tr><td width="70%" align="center"><b>UNIVERSITY OF NORTHWESTERN MINDANAO</b><br>
              <span style="font-size:8pt;">College of Information &amp; Communications Technology</span></td>
              <td width="30%" style="font-size:8pt;">Document No: ITIP-3<br>Issue No.: 1 &nbsp; Revision No.: N/A</td></tr>
          <tr><td align="center"><b>INTERNSHIP 2025 PERFORMANCE EVALUATION FORM</b></td><td style="font-size:8pt;">Date: ' . $esc($e->submitted_on?->format('F j, Y') ?? '') . '</td></tr>
        </table>'
        . ($isDraft ? '<div style="color:#b91c1c;font-weight:bold;font-size:8pt;">DRAFT &mdash; not yet submitted to the coordinator</div>' : '')
        . '<br>
        <table cellpadding="3" border="1" style="' . $cell . 'font-size:8.5pt;">
          <tr><td width="65%">Name (Last, First, MI): <b>' . $esc($s->last_name . ', ' . $s->first_name) . '</b></td><td width="35%">ID No.: <b>' . $esc($s->student_number) . '</b></td></tr>
          <tr><td>Course: <b>' . $esc($s->program?->name ?? '') . '</b></td><td>Hours Required: <b>' . $esc($s->required_hours) . '</b></td></tr>
        </table>
        <br><b style="font-size:8.5pt;">HOST TRAINING ESTABLISHMENT (HTE) / ORGANIZATION / COMPANY</b>
        <table cellpadding="3" border="1" style="' . $cell . 'font-size:8.5pt;">
          <tr><td width="50%">Company / Organization Name: <b>' . $esc($company?->name ?? '') . '</b></td><td width="50%">Address: <b>' . $esc($company?->city ?? '') . '</b></td></tr>
          <tr><td>Mentor / Supervisor: <b>' . $esc($e->evaluator_name ?? $company?->supervisor_name ?? '') . '</b></td><td>Designation: <b>Company Supervisor</b></td></tr>
        </table>
        <br><b>PERFORMANCE EVALUATION</b>'
        . $sectionHtml . '
        <br>
        <table cellpadding="4" border="1" style="' . $cell . 'font-size:8.5pt;">
          <tr><td>How well do you think is this student suited for the type of work that he/she performed during the internship?<br>' . $suit . '</td></tr>
          <tr><td>If you were in the position to do so, would you hire him/her for employment?<br>' . $hire . '</td></tr>
        </table>
        <div style="font-size:8pt;">Overall weighted rating: <b>' . $esc($e->score ?? '—') . ' / 5</b> (Tasks 40%, Performance 40%, Attitude 20%)</div>';

        $pdf->writeHTML($html, true, false, true, false, '');

        // Signature block, kept together on one page
        $y = $pdf->GetY() + 8;
        if ($y > 297 - 22 - 42) {
            $pdf->AddPage();
            $y = $pdf->GetY() + 4;
        }
        $pdf->SetY($y);

        // Left: printed name line (for a wet signature on a printed copy)
        $pdf->SetFont('dejavusans', '', 9);
        $pdf->Line(18, $y + 22, 90, $y + 22);
        $pdf->SetXY(18, $y + 23);
        $pdf->MultiCell(72, 10, ($e->evaluator_name ?: 'Mentor / Supervisor') . "\n(Signature Over Printed Name)\nDate: " . ($e->submitted_on?->format('F j, Y') ?? ''), 0, 'L');

        if ($signer) {
            // Right: visible signature stamp; TCPDF attaches the real cryptographic signature to this box
            [$x, $w, $h] = [105, 87, 34];
            $stamp = "Digitally signed by:\n{$signer['name']}\n"
                   . "PNPKI serial: {$signer['serial']}\n"
                   . 'Date: ' . now()->format('Y-m-d H:i:s T');
            $pdf->SetDrawColor(30, 58, 138);
            $pdf->Rect($x, $y, $w, $h);
            $pdf->SetFont('dejavusans', '', 7.5);
            $pdf->SetXY($x + 2, $y + 2);
            $pdf->MultiCell($w - 4, $h - 4, $stamp, 0, 'L');

            $chain = null;
            if ($signer['extra']) {
                $chain = tempnam(sys_get_temp_dir(), 'pnpki');   // public certificates only
                file_put_contents($chain, implode("\n", $signer['extra']));
            }

            try {
                $pdf->setSignature($signer['cert'], $signer['pkey'], '', $chain ?: '', 2, [
                    'Name'        => $signer['name'],
                    'Reason'      => 'OJT evaluation of ' . $s->full_name,
                    'Location'    => $s->company?->name ?? '',
                    'ContactInfo' => '',
                ]);
                $pdf->setSignatureAppearance($x, $y, $w, $h, $pdf->getPage());

                return self::footerAndOutput($pdf, $e);
            } finally {
                if ($chain) {
                    @unlink($chain);
                }
            }
        }

        $pdf->SetFont('dejavusans', '', 7.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetXY(105, $y + 2);
        $pdf->MultiCell(87, 10, 'This copy is not digitally signed.', 0, 'L');

        return self::footerAndOutput($pdf, $e);
    }

    private static function footerAndOutput(\TCPDF $pdf, Evaluation $e): string
    {
        $pdf->SetFont('dejavusans', '', 7);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetXY(18, 297 - 16);
        $pdf->Cell(0, 5, 'Ref EVAL-' . $e->id . '  |  Generated ' . now()->format('Y-m-d H:i'), 0, 0, 'L');

        return $pdf->Output('evaluation.pdf', 'S');
    }

    private static function row(string $label, string $value): string
    {
        return '<tr><td width="75%">' . $label . '</td><td width="25%" align="center">' . htmlspecialchars($value) . '</td></tr>';
    }
}
