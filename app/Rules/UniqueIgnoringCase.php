<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * "Unique" that ignores capitals and stray spaces, whatever the database does by default:
 * Juan.Cruz@x.com and juan.cruz@x.com are the same account, BSIT-1 and bsit-1 are the same student.
 */
class UniqueIgnoringCase implements ValidationRule
{
    public function __construct(
        private string $table,
        private string $column,
        private ?Model $ignore = null,
        private ?string $message = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $needle = mb_strtolower(trim((string) $value));

        $taken = DB::table($this->table)
            ->whereRaw('LOWER(TRIM(' . $this->column . ')) = ?', [$needle])
            ->when($this->ignore, fn ($q) => $q->where($this->ignore->getKeyName(), '!=', $this->ignore->getKey()))
            ->exists();

        if ($taken) {
            $fail($this->message ?? 'That ' . str_replace('_', ' ', $this->column) . ' is already in use.');
        }
    }
}
