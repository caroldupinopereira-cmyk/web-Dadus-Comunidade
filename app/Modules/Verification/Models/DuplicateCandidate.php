<?php

namespace App\Modules\Verification\Models;

use App\Modules\Citizens\Models\Citizen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DuplicateCandidate extends Model
{
    protected $fillable = [
        'citizen_a_id', 'citizen_b_id', 'similarity_score', 'match_signals',
        'status', 'resolved_by', 'resolution_reason', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'match_signals' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function citizenA(): BelongsTo
    {
        return $this->belongsTo(Citizen::class, 'citizen_a_id');
    }

    public function citizenB(): BelongsTo
    {
        return $this->belongsTo(Citizen::class, 'citizen_b_id');
    }
}
