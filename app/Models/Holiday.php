<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** A day with no regular duty. Weekdays listed here are treated like weekends. */
class Holiday extends Model
{
    public const TYPES = ['regular' => 'Regular holiday', 'special' => 'Special non-working day', 'local' => 'Local / school'];

    protected $fillable = ['date', 'name', 'type'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    /** @var array<string, string>|null date => name, loaded once per request */
    private static ?array $map = null;

    public static function forget(): void
    {
        self::$map = null;
    }

    /** @return array<string, string> */
    public static function map(): array
    {
        return self::$map ??= static::query()->pluck('name', 'date')->mapWithKeys(fn ($name, $date) => [Carbon::parse($date)->toDateString() => $name])->all();
    }

    public static function nameOn(Carbon $date): ?string
    {
        return self::map()[$date->toDateString()] ?? null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::forget());
        static::deleted(fn () => self::forget());
    }

    /**
     * Standard fixed-date and Holy Week holidays of the Philippines for one year.
     * Holidays proclaimed year by year (Eid'l Fitr, Eid'l Adha, Chinese New Year...) are added by the administrator.
     *
     * @return array<int, array{date: string, name: string, type: string}>
     */
    public static function defaultsFor(int $year): array
    {
        $easter = self::easter($year);
        $lastMondayOfAugust = Carbon::create($year, 8, 31)->startOfDay();
        while (! $lastMondayOfAugust->isMonday()) {
            $lastMondayOfAugust->subDay();
        }

        $rows = [
            ["{$year}-01-01", "New Year's Day", 'regular'],
            [$easter->copy()->subDays(3)->toDateString(), 'Maundy Thursday', 'regular'],
            [$easter->copy()->subDays(2)->toDateString(), 'Good Friday', 'regular'],
            [$easter->copy()->subDay()->toDateString(), 'Black Saturday', 'special'],
            ["{$year}-04-09", 'Araw ng Kagitingan', 'regular'],
            ["{$year}-05-01", 'Labor Day', 'regular'],
            ["{$year}-06-12", 'Independence Day', 'regular'],
            ["{$year}-08-21", 'Ninoy Aquino Day', 'special'],
            [$lastMondayOfAugust->toDateString(), 'National Heroes Day', 'regular'],
            ["{$year}-11-01", "All Saints' Day", 'special'],
            ["{$year}-11-30", 'Bonifacio Day', 'regular'],
            ["{$year}-12-08", 'Feast of the Immaculate Conception', 'special'],
            ["{$year}-12-24", 'Christmas Eve', 'special'],
            ["{$year}-12-25", 'Christmas Day', 'regular'],
            ["{$year}-12-30", 'Rizal Day', 'regular'],
            ["{$year}-12-31", "New Year's Eve", 'special'],
        ];

        return array_map(fn ($r) => ['date' => $r[0], 'name' => $r[1], 'type' => $r[2]], $rows);
    }

    /** Adds the standard holidays of a year; days the administrator already entered are left alone. Returns how many were added. */
    public static function seedYear(int $year): int
    {
        $added = 0;
        foreach (self::defaultsFor($year) as $row) {
            if (! static::where('date', $row['date'])->exists()) {
                static::create($row);
                $added++;
            }
        }

        return $added;
    }

    /** Gregorian Easter Sunday (Meeus/Jones/Butcher), no PHP calendar extension needed */
    public static function easter(int $year): Carbon
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day   = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($year, $month, $day)->startOfDay();
    }
}
