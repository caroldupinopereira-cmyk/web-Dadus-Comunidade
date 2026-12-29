<?php

namespace App\Modules\Citizens\Services;

use App\Models\User;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Households\Models\Household;
use App\Modules\Households\Services\HouseholdService;
use App\Modules\Regions\Services\RegionHierarchyService;
use App\Modules\Verification\Models\VerificationCase;
use App\Modules\Verification\Services\DuplicateDetectionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class CitizenService
{
    public function __construct(
        private readonly IdentityProtectionService $identity,
        private readonly RegionHierarchyService $regions,
        private readonly HouseholdService $households,
        private readonly DuplicateDetectionService $duplicates,
        private readonly AuditService $audit,
    ) {
    }

    /**
     * BP-01: Atomic 4-stage citizen registration.
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, ?User $actor = null, ?string $deviceClaimedAt = null): Citizen
    {
        $chain = $this->regions->validateChain(
            (int) $data['municipality_id'],
            isset($data['posto_id']) && $data['posto_id'] !== '' ? (int) $data['posto_id'] : null,
            (int) $data['suco_id'],
            (int) $data['aldeia_id'],
        );

        if (! $chain['valid']) {
            throw new InvalidArgumentException((string) $chain['error']);
        }

        return DB::transaction(function () use ($data, $actor, $deviceClaimedAt): Citizen {
            $biPlain = $data['bi_number'] ?? null;
            $electoralPlain = $data['electoral_number'] ?? null;
            $phonePlain = $data['phone'] ?? null;

            $citizen = Citizen::create([
                'internal_code' => 'CIT-'.strtoupper(Str::random(8)),
                'legal_name' => trim((string) $data['legal_name']),
                'legal_name_normalized' => $this->regions->normalize((string) $data['legal_name']),
                'dob' => ! empty($data['dob_unknown']) ? null : ($data['dob'] ?? null),
                'dob_unknown' => (bool) ($data['dob_unknown'] ?? false),
                'dob_unknown_reason' => $data['dob_unknown_reason'] ?? null,
                'gender' => $data['gender'] ?? null,
                'bi_encrypted' => $this->identity->encrypt($biPlain),
                'bi_masked' => $this->identity->mask($biPlain),
                'bi_hmac' => $this->identity->hmac($biPlain),
                'electoral_number_encrypted' => $this->identity->encrypt($electoralPlain),
                'electoral_number_masked' => $this->identity->mask($electoralPlain),
                'phone_encrypted' => $this->identity->encrypt($phonePlain),
                'address_landmark' => $data['address_landmark'] ?? null,
                'municipality_id' => (int) $data['municipality_id'],
                'posto_id' => isset($data['posto_id']) && $data['posto_id'] !== '' ? (int) $data['posto_id'] : null,
                'suco_id' => (int) $data['suco_id'],
                'aldeia_id' => (int) $data['aldeia_id'],
                'lifecycle_status' => 'active',
                'review_status' => 'submitted',
                'duplicate_flag' => 'none',
                'submission_source' => $actor ? 'officer' : 'public_portal',
                'submitted_by' => $actor?->id,
                'last_updated_by' => $actor?->id,
                'lock_version' => 1,
                'device_claimed_at' => $deviceClaimedAt,
                'server_received_at' => now(),
            ]);

            if (! empty($data['household_id'])) {
                $household = Household::findOrFail((int) $data['household_id']);
                $this->households->addOrTransferMember(
                    $household,
                    $citizen,
                    (string) ($data['role_in_household'] ?? 'other'),
                    $actor
                );
            } elseif (! empty($data['create_household'])) {
                $household = $this->households->createHousehold($citizen->regionArray(), $actor, $citizen->id);
                $this->households->addOrTransferMember($household, $citizen, 'head', $actor);
            }

            VerificationCase::create([
                'citizen_id' => $citizen->id,
                'action' => 'submit',
                'actor_id' => $actor?->id,
                'reason' => $actor ? null : 'Public portal self-registration',
                'citizen_lock_version' => 1,
            ]);

            $this->duplicates->detectForCitizen($citizen);

            $this->audit->log(
                $actor ? 'citizen.registered' : 'citizen.public_submitted',
                $actor,
                'success',
                'citizen',
                $citizen->id,
                $citizen->municipality_id
            );

            return $citizen->fresh();
        });
    }

    /**
     * Update citizen with optimistic locking and re-verification on key field changes.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Citizen $citizen, array $data, int $expectedVersion, User $actor): Citizen
    {
        if ($citizen->lock_version !== $expectedVersion) {
            throw new RuntimeException('STALE_VERSION');
        }

        return DB::transaction(function () use ($citizen, $data, $actor): Citizen {
            $keyChanged = trim((string) $data['legal_name']) !== $citizen->legal_name
                || ($data['dob'] ?? null) !== $citizen->dob?->format('Y-m-d');

            $updates = [
                'legal_name' => trim((string) $data['legal_name']),
                'legal_name_normalized' => $this->regions->normalize((string) $data['legal_name']),
                'dob' => ! empty($data['dob_unknown']) ? null : ($data['dob'] ?? null),
                'dob_unknown' => (bool) ($data['dob_unknown'] ?? false),
                'dob_unknown_reason' => $data['dob_unknown_reason'] ?? null,
                'gender' => $data['gender'] ?? $citizen->gender,
                'address_landmark' => $data['address_landmark'] ?? $citizen->address_landmark,
                'last_updated_by' => $actor->id,
                'lock_version' => $citizen->lock_version + 1,
            ];

            if (! empty($data['bi_number'])) {
                $updates['bi_encrypted'] = $this->identity->encrypt($data['bi_number']);
                $updates['bi_masked'] = $this->identity->mask($data['bi_number']);
                $updates['bi_hmac'] = $this->identity->hmac($data['bi_number']);
                $keyChanged = true;
            }

            if ($citizen->review_status === 'verified' && $keyChanged) {
                $updates['review_status'] = 'pending_review';
                VerificationCase::create([
                    'citizen_id' => $citizen->id,
                    'action' => 'reverify_triggered',
                    'actor_id' => $actor->id,
                    'reason' => 'Key identity attribute modified after verification',
                    'citizen_lock_version' => $updates['lock_version'],
                ]);
            }

            $citizen->update($updates);

            $this->audit->log('citizen.updated', $actor, 'success', 'citizen', $citizen->id, $citizen->municipality_id);

            return $citizen->fresh();
        });
    }

    public function archive(Citizen $citizen, string $reason, User $actor): Citizen
    {
        return DB::transaction(function () use ($citizen, $reason, $actor): Citizen {
            $citizen->update([
                'lifecycle_status' => 'archived',
                'archived_by' => $actor->id,
                'archived_at' => now(),
                'archive_reason' => $reason,
                'lock_version' => $citizen->lock_version + 1,
            ]);

            if ($membership = $citizen->activeMembership()->first()) {
                $membership->update([
                    'status' => 'ended',
                    'ended_at' => now(),
                    'ended_reason' => 'citizen_archived',
                ]);
            }

            $this->audit->log('citizen.archived', $actor, 'success', 'citizen', $citizen->id, $citizen->municipality_id, [
                'reason' => $reason,
            ]);

            return $citizen->fresh();
        });
    }

    /**
     * BP-06: Controlled server-side reveal with mandatory audit log.
     *
     * @return array{bi: string|null, electoral_number: string|null, phone: string|null}
     */
    public function revealIdentity(Citizen $citizen, string $reason, User $actor): array
    {
        $this->audit->log('citizen.identity_revealed', $actor, 'success', 'citizen', $citizen->id, $citizen->municipality_id, [
            'reason' => $reason,
        ]);

        return [
            'bi' => $this->identity->decrypt($citizen->bi_encrypted),
            'electoral_number' => $this->identity->decrypt($citizen->electoral_number_encrypted),
            'phone' => $this->identity->decrypt($citizen->phone_encrypted),
        ];
    }
}
