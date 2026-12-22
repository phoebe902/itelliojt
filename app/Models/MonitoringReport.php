<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringReport extends Model
{
    public const MODES = ['onsite' => 'On-site visit', 'online' => 'Online meeting', 'phone' => 'Phone call'];

    public const STANDINGS = [
        'on_track'        => ['On track',        'bg-emerald-50 text-emerald-700'],
        'needs_attention' => ['Needs attention', 'bg-amber-50 text-amber-700'],
        'critical'        => ['Critical',        'bg-rose-50 text-rose-700'],
    ];

    protected $fillable = ['student_id', 'author_id', 'visit_date', 'mode', 'standing', 'findings', 'recommendations'];

    protected function casts(): array
    {
        return ['visit_date' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
