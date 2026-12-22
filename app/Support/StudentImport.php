<?php

namespace App\Support;

use App\Models\Program;
use App\Models\Student;
use Illuminate\Support\Str;

/**
 * Reads a CSV of students who are eligible for OJT and adds them to the student records.
 * Those records are also the list that sign-up checks a student's name and ID number against.
 */
class StudentImport
{
    public const MAX_ROWS = 2000;

    /** Accepted header names (compared in lower case, ignoring spaces, dashes and underscores) */
    private const HEADERS = [
        'student_number' => ['studentnumber', 'studentno', 'studentid', 'idnumber', 'idno', 'id'],
        'first_name'     => ['firstname', 'givenname', 'first'],
        'last_name'      => ['lastname', 'surname', 'familyname', 'last'],
        'college'        => ['college', 'collegecode', 'collegename', 'department'],
        'program'        => ['program', 'programcode', 'course', 'coursecode'],
        'required_hours' => ['requiredhours', 'hours', 'ojthours'],
    ];

    public const TEMPLATE = "student_number,first_name,last_name,college,program,required_hours\n"
        . "2024-00123,Juan,Dela Cruz,CICT,BSIT,486\n"
        . "2024-00456,Maria,Santos,CICT,BSIS,\n";

    /** Lower-case, accent-free, single-spaced: how names are compared at sign-up */
    public static function normalizeName(?string $name): string
    {
        return (string) Str::of((string) $name)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish();
    }

    /**
     * @return array{created: int, skipped: int, errors: array<int, string>, fatal: ?string}
     */
    public static function run(string $path): array
    {
        $out = ['created' => 0, 'skipped' => 0, 'errors' => [], 'fatal' => null];

        $rows = self::readRows($path);
        if ($rows === null) {
            $out['fatal'] = 'The file could not be read.';

            return $out;
        }

        // the first row that has anything in it is the header
        while ($rows && ! array_filter($rows[array_key_first($rows)], fn ($c) => trim((string) $c) !== '')) {
            unset($rows[array_key_first($rows)]);
        }
        if (! $rows) {
            $out['fatal'] = 'The file is empty.';

            return $out;
        }
        $headerLine = array_key_first($rows) + 1;
        $header     = array_shift($rows);

        // Map the header cells to our fields
        $map = [];
        foreach ($header as $i => $cell) {
            $key = preg_replace('/[^a-z0-9]/', '', strtolower($cell));
            foreach (self::HEADERS as $field => $aliases) {
                if (! isset($map[$field]) && in_array($key, $aliases, true)) {
                    $map[$field] = $i;
                }
            }
        }
        foreach (['student_number', 'first_name', 'last_name'] as $required) {
            if (! isset($map[$required])) {
                $out['fatal'] = 'The first row must be a header with the columns student_number, first_name and last_name (college and program are required; required_hours is optional and defaults to the hours of the program).';

                return $out;
            }
        }

        // A program is found by "CICT-BSIT" (college code and program code), by its name, or by its code alone when no other college uses it
        // With a college column, the program is looked up inside that college (so two colleges may share a program code)
        $colleges   = \App\Models\College::all()->flatMap(fn ($c) => [self::normalizeName($c->code) => $c, self::normalizeName($c->name) => $c]);
        $all        = Program::with('college')->get();
        $inCollege  = $all->flatMap(fn (Program $p) => [
            $p->college_id . '|' . self::normalizeName($p->code) => $p,
            $p->college_id . '|' . self::normalizeName($p->name) => $p,
        ]);
        $codeCounts = $all->countBy(fn (Program $p) => self::normalizeName($p->code));
        $programs   = $all->flatMap(fn (Program $p) => array_filter([
            self::normalizeName($p->full_code) => $p,
            self::normalizeName($p->name)      => $p,
            ($codeCounts[self::normalizeName($p->code)] ?? 0) === 1 ? self::normalizeName($p->code) : null => $p,
        ], fn ($v, $k) => $k !== '', ARRAY_FILTER_USE_BOTH));
        $existing = Student::pluck('student_number')->map(fn ($n) => mb_strtolower(trim($n)))->flip();
        $seen     = [];

        $get = fn (array $row, string $field) => isset($map[$field]) ? trim((string) ($row[$map[$field]] ?? '')) : '';

        $count = 0;
        foreach ($rows as $offset => $row) {
            $line = $headerLine + $offset + 1;   // the row number in the file
            if (! array_filter($row, fn ($c) => trim((string) $c) !== '')) {
                continue;   // blank line
            }
            if (++$count > self::MAX_ROWS) {
                $out['errors'][] = 'Only the first ' . self::MAX_ROWS . ' rows were read; split the file and import the rest separately.';
                break;
            }

            $number = $get($row, 'student_number');
            $first  = $get($row, 'first_name');
            $last   = $get($row, 'last_name');
            $prog   = $get($row, 'program');
            $coll   = $get($row, 'college');
            $hours  = $get($row, 'required_hours');
            $key    = mb_strtolower($number);

            if ($number === '' || $first === '' || $last === '') {
                $out['errors'][] = "Line {$line}: student number, first name and last name are all required.";
                continue;
            }
            if (mb_strlen($number) > 30 || mb_strlen($first) > 60 || mb_strlen($last) > 60) {
                $out['errors'][] = "Line {$line}: a value is too long.";
                continue;
            }
            if (isset($seen[$key])) {
                $out['errors'][] = "Line {$line}: {$number} appears more than once in this file.";
                continue;
            }
            $seen[$key] = true;

            if ($existing->has($key)) {
                $out['skipped']++;
                continue;
            }

            // The program decides the student's college (and so which coordinator sees them) and the OJT hours
            $college = null;
            if ($coll !== '') {
                $college = $colleges->get(self::normalizeName($coll));
                if (! $college) {
                    $out['errors'][] = "Line {$line}: college \"{$coll}\" was not found. Use a college code from the Programs sheet of the template, like CICT.";
                    continue;
                }
            }
            $program = $prog === '' ? null : ($college
                ? $inCollege->get($college->id . '|' . self::normalizeName($prog))
                : $programs->get(self::normalizeName($prog)));
            if (! $program) {
                $out['errors'][] = $prog === ''
                    ? "Line {$line}: the program is required (it decides the OJT hours)."
                    : "Line {$line}: program \"{$prog}\" was not found" . ($college ? " in {$college->code}." : '. Fill the college column too, like CICT and BSIT.');
                continue;
            }

            if ($hours !== '' && (! ctype_digit($hours) || (int) $hours < 1 || (int) $hours > 5000)) {
                $out['errors'][] = "Line {$line}: required hours must be a whole number between 1 and 5000.";
                continue;
            }

            Student::create([
                'student_number' => $number,
                'first_name'     => $first,
                'last_name'      => $last,
                'program_id'     => $program->id,
                'required_hours' => $hours !== '' ? (int) $hours : ($program?->hours ?: 486),
                'rendered_hours' => 0,
                'carried_hours'  => 0,
                'risk_level'     => 'on_track',
            ]);
            $out['created']++;
        }

        return $out;
    }

    /** Rows of the first sheet of an .xlsx, or of a comma / semicolon / tab separated file; keys are 0-based row positions */
    private static function readRows(string $path): ?array
    {
        $head = @file_get_contents($path, false, null, 0, 4);

        if ($head === "PK\x03\x04") {   // an Excel workbook is a zip file
            return SimpleXlsx::read($path);
        }

        $handle = fopen($path, 'r');
        if (! $handle) {
            return null;
        }

        $first = fgets($handle);
        if ($first === false) {
            fclose($handle);

            return [];
        }
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);   // Excel adds a byte-order mark
        $delim = collect([',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")])
            ->sortDesc()->keys()->first();

        $rows = [str_getcsv($first, $delim)];
        while (($row = fgetcsv($handle, 0, $delim)) !== false) {
            $rows[] = $row === [null] ? [] : $row;
        }
        fclose($handle);

        return $rows;
    }

    /** Excel template: a Students sheet with a header and a few sample rows, and a Programs sheet listing the codes that can be used */
    public static function templateWorkbook(): string
    {
        $programs = Program::with('college')->orderBy('code')->get();
        $codes    = $programs->map(fn ($p) => [$p->college?->code ?? '', $p->code])->values()->all() ?: [['CICT', 'BSIT'], ['CICT', 'BSIS']];

        $people = [
            ['Juan', 'Dela Cruz'], ['Maria', 'Santos'], ['Jose', 'Reyes'], ['Ana', 'Garcia'], ['Mark', 'Villanueva'],
            ['Angela', 'Mendoza'], ['Paolo', 'Bautista'], ['Kristine', 'Ramos'], ['Carlo', 'Aquino'], ['Bianca', 'Lopez'],
        ];

        $rows = [['student_number', 'first_name', 'last_name', 'college', 'program', 'required_hours']];
        foreach ($people as $i => [$first, $last]) {
            [$college, $program] = $codes[$i % count($codes)];
            $rows[] = [sprintf('2024-%05d', 101 + $i), $first, $last, $college, $program, $i === 0 ? '486' : ''];
        }

        $guide = [['College (college column)', 'Program (program column)', 'Program name', 'Default OJT hours']];
        foreach ($programs as $p) {
            $guide[] = [$p->college?->code ?? '', $p->code, $p->name, (string) ($p->hours ?: '')];
        }
        $guide[] = [];
        $guide[] = ['Notes'];
        $guide[] = ['Replace the sample rows on the Students sheet with your own students.'];
        $guide[] = ['required_hours is optional: leave it blank to use the program\'s hours.'];
        $guide[] = ['Students already on the list are skipped, so importing twice is safe.'];

        return SimpleXlsx::write(['Students' => $rows, 'Programs' => $guide], ['Students' => [18, 16, 20, 12, 12, 16], 'Programs' => [24, 24, 44, 18]]);
    }
}
