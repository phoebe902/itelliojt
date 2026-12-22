<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Portable data backup: every table's rows are written to one compressed JSON file, so no
 * database tools are needed. The table structure comes from the migrations, so a restore
 * needs the same migrations to have been run. Uploaded files (storage/app/public) are not included.
 */
class Backup
{
    private const SKIP = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'migrations'];

    public static function dir(): string
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /** @return string[] the tables included in a backup */
    private static function tables(): array
    {
        // Real base tables only (views excluded), and only ones MySQL can actually read.
        // Orphaned/stale entries (e.g. a leftover `alerts` table after a crashed import or
        // a dropped table still listed in the data dictionary) are skipped instead of
        // breaking the whole backup.
        return collect(Schema::getTables())
            ->map(fn ($t) => $t['name'])
            ->map(fn ($t) => str_contains($t, '.') ? substr($t, strrpos($t, '.') + 1) : $t)
            ->reject(fn ($t) => in_array($t, self::SKIP, true))
            ->filter(function ($t) {
                try {
                    DB::table($t)->limit(1)->get();

                    return true;
                } catch (\Illuminate\Database\QueryException) {
                    return false;
                }
            })
            ->values()->all();
    }

    public static function create(string $label = 'manual'): string
    {
        $data = ['created_at' => now()->toIso8601String(), 'app' => 'IntelliOJT', 'tables' => []];

        foreach (self::tables() as $table) {
            $data['tables'][$table] = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
        }

        $name = 'backup-' . now()->format('Y-m-d_His') . "-{$label}.json.gz";
        File::put(self::dir() . '/' . $name, gzencode(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), 6));

        return $name;
    }

    /** @return array<int, array{name: string, size: int, at: \Illuminate\Support\Carbon}> newest first */
    public static function list(): array
    {
        return collect(File::files(self::dir()))
            ->filter(fn ($f) => str_ends_with($f->getFilename(), '.json.gz'))
            ->map(fn ($f) => ['name' => $f->getFilename(), 'size' => $f->getSize(), 'at' => \Illuminate\Support\Carbon::createFromTimestamp($f->getMTime())])
            ->sortByDesc('at')->values()->all();
    }

    /** Resolve a backup file name safely (no path tricks) */
    public static function path(string $name): ?string
    {
        if (! preg_match('/^backup-[\w\-]+\.json\.gz$/', $name)) {
            return null;
        }
        $path = self::dir() . '/' . $name;

        return File::exists($path) ? $path : null;
    }

    /** Remove all but the newest $keep automatic backups */
    public static function prune(int $keep = 14): void
    {
        collect(self::list())->filter(fn ($b) => str_contains($b['name'], '-auto'))->slice($keep)
            ->each(fn ($b) => File::delete(self::dir() . '/' . $b['name']));
    }

    /**
     * Replace the current data with the backup. A safety backup is taken first.
     * @throws \RuntimeException when the file is unreadable or does not match the database
     */
    public static function restore(string $name): void
    {
        $path = self::path($name) ?? throw new \RuntimeException('That backup file was not found.');
        $json = json_decode((string) gzdecode((string) File::get($path)), true);

        if (! is_array($json) || ! isset($json['tables']) || ! is_array($json['tables'])) {
            throw new \RuntimeException('That file is not a valid IntelliOJT backup.');
        }

        $existing = self::tables();
        foreach (array_keys($json['tables']) as $t) {
            if (! in_array($t, $existing, true)) {
                throw new \RuntimeException("The backup has a table (\"{$t}\") that this database does not have. Run the migrations first.");
            }
        }

        self::create('before-restore');

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($json) {
                foreach (self::tables() as $table) {
                    DB::table($table)->delete();
                }
                foreach ($json['tables'] as $table => $rows) {
                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        \Illuminate\Support\Facades\Cache::forget('settings');
    }
}
