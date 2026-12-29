<?php

namespace App\Modules\Households\Services;

use App\Models\User;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Households\Models\Household;
use App\Modules\Households\Models\HouseholdMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class HouseholdService
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function createHousehold(array $region, ?User $actor = null, ?int $headCitizenId = null): Household
    {
        return DB::transaction(function () use ($region, $actor, $headCitizenId): Household {
            $household = Household::create([
                'household_code' => 'HH-'.strtoupper(Str::random(8)),
                'municipality_id' => $region['municipality_id'],
                'posto_id' => $region['posto_id'] ?? null,
                'suco_id' => $region['suco_id'],
                'aldeia_id' => $region['aldeia_id'],
                'head_citizen_id' => $headCitizenId,
                'status' => $headCitizenId ? 'active' : 'incomplete',
                'lock_version' => 1,
                'created_by' => $actor?->id,
                'updated_by' => $actor?->id,
            ]);

            $this->audit->log('household.created', $actor, 'success', 'household', $household->id, $household->municipality_id);

            return $household;
        });
    }

    public function addOrTransferMember(
        Household $targetHousehold,
        Citizen $citizen,
        string $roleInHousehold,
        ?User $actor = null,
        ?int $replacementHeadId = null,
    ): HouseholdMembership {
        return DB::transaction(function () use ($targetHousehold, $citizen, $roleInHousehold, $actor, $replacementHeadId): HouseholdMembership {
            $current = HouseholdMembership::where('citizen_id', $citizen->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if ($current) {
                if ($current->household_id === $targetHousehold->id) {
                    throw new InvalidArgumentException('Citizen is already an active member of this household.');
                }

                $sourceHousehold = Household::lockForUpdate()->findOrFail($current->household_id);
                if ($sourceHousehold->head_citizen_id === $citizen->id) {
                    $otherCount = HouseholdMembership::where('household_id', $sourceHousehold->id)
                        ->where('status', 'active')
                        ->where('citizen_id', '!=', $citizen->id)
                        ->count();

                    if ($otherCount > 0 && $replacementHeadId === null) {
                        throw new InvalidArgumentException('Replacement household head is required before transferring current head.');
                    }

                    if ($replacementHeadId !== null) {
                        $validReplacement = HouseholdMembership::where('household_id', $sourceHousehold->id)
                            ->where('citizen_id', $replacementHeadId)
                            ->where('status', 'active')
                            ->first();
                        if (! $validReplacement) {
                            throw new InvalidArgumentException('Replacement head must be an active member of the source household.');
                        }
                        $validReplacement->update(['role_in_household' => 'head']);
                        $sourceHousehold->update(['head_citizen_id' => $replacementHeadId, 'updated_by' => $actor?->id]);
                    } else {
                        $sourceHousehold->update(['head_citizen_id' => null, 'status' => 'archived', 'updated_by' => $actor?->id]);
                    }
                }

                $current->update([
                    'status' => 'ended',
                    'ended_at' => now(),
                    'ended_reason' => 'transferred',
                ]);
            }

            $membership = HouseholdMembership::create([
                'household_id' => $targetHousehold->id,
                'citizen_id' => $citizen->id,
                'role_in_household' => $roleInHousehold,
                'status' => 'active',
                'started_at' => now(),
                'created_by' => $actor?->id,
            ]);

            if ($roleInHousehold === 'head' || $targetHousehold->head_citizen_id === null) {
                $targetHousehold->update([
                    'head_citizen_id' => $citizen->id,
                    'status' => 'active',
                    'updated_by' => $actor?->id,
                    'lock_version' => $targetHousehold->lock_version + 1,
                ]);
            }

            $this->audit->log('household.member_assigned', $actor, 'success', 'household', $targetHousehold->id, $targetHousehold->municipality_id, [
                'citizen_id' => $citizen->id,
                'role_in_household' => $roleInHousehold,
            ]);

            return $membership;
        });
    }
}
