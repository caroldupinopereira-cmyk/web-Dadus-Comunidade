<?php

namespace App\Modules\Auth\Policies;

use App\Models\User;
use App\Modules\Auth\Services\RbacService;

class AccessPolicy
{
    public function __construct(private readonly RbacService $rbac)
    {
    }

    public function manageAccounts(User $actor, ?User $target = null): bool
    {
        if (! $this->rbac->hasPermission($actor, 'manage_accounts')) {
            return false;
        }

        // Prevent self-privilege escalation or self-assignment tampering.
        if ($target !== null && $actor->id === $target->id) {
            return false;
        }

        return true;
    }

    public function manageTechnicalSettings(User $actor): bool
    {
        return $this->rbac->hasPermission($actor, 'manage_technical_settings');
    }

    public function manageRegions(User $actor): bool
    {
        return $this->rbac->hasPermission($actor, 'manage_regions');
    }

    public function viewSystemAudit(User $actor): bool
    {
        return $this->rbac->hasPermission($actor, 'view_system_audit');
    }

    /**
     * @param  array{municipality_id?: int|null, posto_id?: int|null, suco_id?: int|null, aldeia_id?: int|null}  $region
     */
    public function performScopedAction(User $actor, string $permission, array $region): bool
    {
        if (! $this->rbac->hasPermission($actor, $permission)) {
            return false;
        }

        return $this->rbac->allowsRegionScope($actor, $region);
    }

    /**
     * Four-eyes verification check: submitter/last editor cannot approve own submission.
     *
     * @param  array{municipality_id?: int|null, posto_id?: int|null, suco_id?: int|null, aldeia_id?: int|null}  $region
     */
    public function verifyCitizen(User $actor, array $region, ?int $submittedByUserId): bool
    {
        if ($submittedByUserId !== null && $actor->id === $submittedByUserId) {
            return false;
        }

        return $this->performScopedAction($actor, 'verify_citizen', $region);
    }
}
