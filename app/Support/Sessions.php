<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class Sessions
{
    /** Sign a person out everywhere (except the current browser) after their password changed */
    public static function endOthers(User $user, ?string $keep = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($keep, fn ($q) => $q->where('id', '!=', $keep))
            ->delete();
    }
}
