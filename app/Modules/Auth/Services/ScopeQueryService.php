<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ScopeQueryService
{
    public function __construct(private readonly RbacService $rbac)
    {
    }

    public function applyRegionScope(Builder $query, User $user): Builder
    {
        $assignment = $this->rbac->activeAssignment($user);
        if (! $assignment || $assignment->role?->code === 'SYS') {
            return $query->whereRaw('1 = 0');
        }

        return match ($assignment->scope_level) {
            'national' => $query,
            'municipality' => $query->where('municipality_id', $assignment->municipality_id),
            'posto' => $query->where('municipality_id', $assignment->municipality_id)
                ->where('posto_id', $assignment->posto_id),
            'suco' => $query->where('municipality_id', $assignment->municipality_id)
                ->when(
                    $assignment->posto_id === null,
                    fn ($q) => $q->whereNull('posto_id'),
                    fn ($q) => $q->where('posto_id', $assignment->posto_id)
                )
                ->where('suco_id', $assignment->suco_id),
            'aldeia' => $query->where('municipality_id', $assignment->municipality_id)
                ->when(
                    $assignment->posto_id === null,
                    fn ($q) => $q->whereNull('posto_id'),
                    fn ($q) => $q->where('posto_id', $assignment->posto_id)
                )
                ->where('suco_id', $assignment->suco_id)
                ->where('aldeia_id', $assignment->aldeia_id),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
