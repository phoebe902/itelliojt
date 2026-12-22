<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Uploaded documents live on the private disk and are only served through an access-checked route */
class Files
{
    public const DISK = 'local';

    public static function store(UploadedFile $file, string $dir): string
    {
        return $file->store($dir, self::DISK);
    }

    /** Which disk currently holds the path (older uploads may still be on the public disk) */
    public static function diskFor(string $path): ?string
    {
        foreach ([self::DISK, 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    public static function url(string $kind, int|string $id): string
    {
        return route('files.show', ['kind' => $kind, 'id' => $id]);
    }
}
