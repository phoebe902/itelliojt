<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class Audit
{
    /** Write one audit entry. Never lets a logging problem break the real request. */
    public static function record(string $event, string $action, string $description, ?User $user = null, ?Request $request = null, $subject = null, array $details = []): void
    {
        try {
            $request ??= request();
            $user    ??= $request->user();

            AuditLog::create([
                'user_id'      => $user?->id,
                'user_name'    => $user?->full_name ?? $user?->username,
                'role'         => $user?->role?->value,
                'event'        => $event,
                'action'       => $action,
                'description'  => $description,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id'   => $subject?->getKey(),
                'details'      => $details ?: null,
                'ip'           => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
