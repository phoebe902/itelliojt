<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActionPlanItem extends Model
{
    protected $fillable = [
        'action_plan_id', 'action_key', 'label', 'metric', 'target', 'baseline', 'due_on', 'status', 'note',
        'required_by_coordinator', 'marked_done_at', 'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'target'                  => 'float',
            'baseline'                => 'float',
            'due_on'                  => 'date',
            'required_by_coordinator' => 'boolean',
            'marked_done_at'          => 'datetime',
            'confirmed_at'            => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ActionPlan::class, 'action_plan_id');
    }
}
