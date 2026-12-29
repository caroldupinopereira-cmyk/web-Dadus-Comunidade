<?php

namespace App\Modules\Households\Models;

use App\Modules\Citizens\Models\Citizen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HouseholdMembership extends Model
{
    protected $fillable = [
        'household_id', 'citizen_id', 'role_in_household', 'status',
        'started_at', 'ended_at', 'ended_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class);
    }
}
