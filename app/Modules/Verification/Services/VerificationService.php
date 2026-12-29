<?php

namespace App\Modules\Verification\Services;

use App\Models\User;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Verification\Models\DuplicateCandidate;
use App\Modules\Verification\Models\VerificationCase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class VerificationService
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function decide(
        Citizen $citizen,
        string $decision,
        ?string $reason,
        int $expectedVersion,
        User $actor,
    ): Citizen {
        if ($citizen->submitted_by === $actor->id || $citizen->last_updated_by === $actor->id) {
            throw new InvalidArgumentException('FOUR_EYES_VIOLATION');
        }

        if ($citizen->lock_version !== $expectedVersion) {
            throw new RuntimeException('STALE_VERSION');
        }

        $targetStatus = match ($decision) {
            'approve' => 'verified',
            'request_correction' => 'needs_correction',
            'reject' => 'rejected',
            default => throw new InvalidArgumentException('INVALID_DECISION'),
        };

        if (in_array($decision, ['request_correction', 'reject'], true) && trim((string) $reason) === '') {
            throw new InvalidArgumentException('REASON_REQUIRED');
        }

        return DB::transaction(function () use ($citizen, $decision, $targetStatus, $reason, $actor): Citizen {
            $newVersion = $citizen->lock_version + 1;
            $updates = [
                'review_status' => $targetStatus,
                'lock_version' => $newVersion,
            ];

            if ($targetStatus === 'verified') {
                $updates['verified_by'] = $actor->id;
                $updates['verified_at'] = now();
            }

            $citizen->update($updates);

            VerificationCase::create([
                'citizen_id' => $citizen->id,
                'action' => $decision,
                'actor_id' => $actor->id,
                'reason' => $reason,
                'citizen_lock_version' => $newVersion,
            ]);

            $this->audit->log("verification.{$decision}", $actor, 'success', 'citizen', $citizen->id, $citizen->municipality_id, [
                'reason' => $reason,
            ]);

            return $citizen->fresh();
        });
    }

    public function resolveDuplicate(
        DuplicateCandidate $candidate,
        string $resolution,
        string $reason,
        User $actor,
        ?int $canonicalCitizenId = null,
    ): DuplicateCandidate {
        return DB::transaction(function () use ($candidate, $resolution, $reason, $actor, $canonicalCitizenId): DuplicateCandidate {
            if ($resolution === 'distinct') {
                $candidate->update([
                    'status' => 'resolved_distinct',
                    'resolved_by' => $actor->id,
                    'resolution_reason' => $reason,
                    'resolved_at' => now(),
                ]);

                $this->audit->log('duplicate.resolved_distinct', $actor, 'success', 'duplicate_candidate', $candidate->id);

                return $candidate->fresh();
            }

            if ($resolution === 'merge') {
                if (! in_array($canonicalCitizenId, [$candidate->citizen_a_id, $candidate->citizen_b_id], true)) {
                    throw new InvalidArgumentException('INVALID_CANONICAL_ID');
                }

                $secondaryId = $canonicalCitizenId === $candidate->citizen_a_id
                    ? $candidate->citizen_b_id
                    : $candidate->citizen_a_id;

                $secondary = Citizen::lockForUpdate()->findOrFail($secondaryId);
                $secondary->update([
                    'lifecycle_status' => 'merged_inactive',
                    'duplicate_flag' => 'resolved_merged',
                    'merged_into_id' => $canonicalCitizenId,
                    'lock_version' => $secondary->lock_version + 1,
                ]);

                if ($membership = $secondary->activeMembership()->first()) {
                    $membership->update([
                        'status' => 'ended',
                        'ended_at' => now(),
                        'ended_reason' => 'merged_inactive',
                    ]);
                }

                $candidate->update([
                    'status' => 'resolved_merged',
                    'resolved_by' => $actor->id,
                    'resolution_reason' => $reason,
                    'resolved_at' => now(),
                ]);

                $this->audit->log('duplicate.resolved_merged', $actor, 'success', 'duplicate_candidate', $candidate->id, null, [
                    'canonical_id' => $canonicalCitizenId,
                    'secondary_id' => $secondaryId,
                ]);

                return $candidate->fresh();
            }

            throw new InvalidArgumentException('INVALID_RESOLUTION');
        });
    }
}
