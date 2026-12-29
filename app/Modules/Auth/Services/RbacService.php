<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Models\UserAssignment;
use Illuminate\Support\Carbon;

class RbacService
{
    public function activeAssignment(User $user): ?UserAssignment
    {
        if (! $user->isActive()) {
            return null;
        }

        $now = Carbon::now();
        $assignment = $user->activeAssignment()->with('role.permissions')->first();

        if (! $assignment) {
            return null;
        }

        if ($assignment->starts_at && $assignment->starts_at->isAfter($now)) {
            return null;
        }

        if ($assignment->expires_at && $assignment->expires_at->isBefore($now)) {
            return null;
        }

        return $assignment;
    }

    public function activeRoleCode(User $user): ?string
    {
        return $this->activeAssignment($user)?->role?->code;
    }

    public function hasPermission(User $user, string $permission): bool
    {
        $assignment = $this->activeAssignment($user);
        if (! $assignment || ! $assignment->role) {
            return false;
        }

        $now = Carbon::now();
        $override = $user->permissionOverrides()
            ->whereHas('permission', fn ($q) => $q->where('code', $permission))
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->first();

        if ($override !== null) {
            return $override->granted;
        }

        return $assignment->role->permissions->contains('code', $permission);
    }

    /**
     * Check whether the user's active assignment covers the target region hierarchy.
     * Supports nullable posto_id (e.g. Ataúro administrative authority).
     *
     * @param  array{municipality_id?: int|null, posto_id?: int|null, suco_id?: int|null, aldeia_id?: int|null}  $targetRegion
     */
    public function allowsRegionScope(User $user, array $targetRegion): bool
    {
        $assignment = $this->activeAssignment($user);
        if (! $assignment) {
            return false;
        }

        // SYS role is technical administration only and has no default registry scope.
        if ($assignment->role?->code === 'SYS') {
            return false;
        }

        return match ($assignment->scope_level) {
            'national' => true,
            'municipality' => $assignment->municipality_id !== null
                && (int) ($targetRegion['municipality_id'] ?? 0) === (int) $assignment->municipality_id,
            'posto' => $assignment->municipality_id !== null
                && $assignment->posto_id !== null
                && (int) ($targetRegion['municipality_id'] ?? 0) === (int) $assignment->municipality_id
                && (int) ($targetRegion['posto_id'] ?? 0) === (int) $assignment->posto_id,
            'suco' => $assignment->municipality_id !== null
                && $assignment->suco_id !== null
                && (int) ($targetRegion['municipality_id'] ?? 0) === (int) $assignment->municipality_id
                && ($assignment->posto_id === null
                    ? ($targetRegion['posto_id'] ?? null) === null
                    : (int) ($targetRegion['posto_id'] ?? 0) === (int) $assignment->posto_id)
                && (int) ($targetRegion['suco_id'] ?? 0) === (int) $assignment->suco_id,
            'aldeia' => $assignment->municipality_id !== null
                && $assignment->suco_id !== null
                && $assignment->aldeia_id !== null
                && (int) ($targetRegion['municipality_id'] ?? 0) === (int) $assignment->municipality_id
                && ($assignment->posto_id === null
                    ? ($targetRegion['posto_id'] ?? null) === null
                    : (int) ($targetRegion['posto_id'] ?? 0) === (int) $assignment->posto_id)
                && (int) ($targetRegion['suco_id'] ?? 0) === (int) $assignment->suco_id
                && (int) ($targetRegion['aldeia_id'] ?? 0) === (int) $assignment->aldeia_id,
            default => false,
        };
    }
}
