<?php

namespace App\Modules\Offline\Services;

use App\Models\User;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Auth\Policies\AccessPolicy;
use App\Modules\Citizens\Services\CitizenService;
use App\Modules\Offline\Models\OfflineDevice;
use App\Modules\Offline\Models\OfflineSyncOperation;
use App\Modules\Regions\Services\RegionHierarchyService;
use InvalidArgumentException;

class OfflineSyncService
{
    public function __construct(
        private readonly AccessPolicy $policy,
        private readonly RegionHierarchyService $regions,
        private readonly CitizenService $citizens,
        private readonly AuditService $audit,
    ) {
    }

    public function provisionDevice(User $user, string $deviceUuid, string $deviceLabel, bool $isSharedDevice): OfflineDevice
    {
        if (! $user->hasPermission('offline_sync')) {
            throw new InvalidArgumentException('OFFLINE_PERMISSION_REQUIRED');
        }

        if ($isSharedDevice) {
            throw new InvalidArgumentException('SHARED_DEVICE_NOT_ALLOWED');
        }

        $hash = hash('sha256', trim($deviceUuid));
        $device = OfflineDevice::updateOrCreate(
            ['user_id' => $user->id, 'device_uuid_hash' => $hash],
            [
                'device_label' => trim($deviceLabel),
                'is_shared_device' => false,
                'provisioned_at' => now(),
                'offline_expires_at' => now()->addHours(24),
                'revoked_at' => null,
            ]
        );

        $this->audit->log('offline.device_provisioned', $user, 'success', 'offline_device', $device->id);

        return $device;
    }

    /**
     * ALG-04: Idempotent offline operation processing with server re-validation.
     *
     * @param  array<string, mixed>  $op
     * @return array{status: string, reason?: string, citizen_id?: int, internal_code?: string}
     */
    public function syncOperation(User $user, OfflineDevice $device, array $op): array
    {
        $opId = (string) $op['client_operation_id'];

        $existing = OfflineSyncOperation::where('user_id', $user->id)
            ->where('client_operation_id', $opId)
            ->first();

        if ($existing) {
            return $existing->response_payload ?? ['status' => $existing->status];
        }

        if (! $user->isActive() || ! $user->hasPermission('offline_sync') || ! $device->isValidForOffline()) {
            return $this->recordResult($user, $device, $opId, 'rejected', ['status' => 'rejected', 'reason' => 'UNAUTHORIZED_OR_EXPIRED'], $op['device_claimed_at'] ?? null);
        }

        $activeVersion = $this->regions->activeVersion()?->version_code;
        if ($activeVersion && ! empty($op['region_version']) && $op['region_version'] !== $activeVersion) {
            $payload = $op['payload'] ?? [];
            $chain = $this->regions->validateChain(
                (int) ($payload['municipality_id'] ?? 0),
                isset($payload['posto_id']) && $payload['posto_id'] !== '' ? (int) $payload['posto_id'] : null,
                (int) ($payload['suco_id'] ?? 0),
                (int) ($payload['aldeia_id'] ?? 0),
            );
            if (! $chain['valid']) {
                return $this->recordResult($user, $device, $opId, 'conflict', ['status' => 'conflict', 'reason' => 'REGION_MASTER_CHANGED'], $op['device_claimed_at'] ?? null);
            }
        }

        $payload = $op['payload'] ?? [];
        $region = [
            'municipality_id' => (int) ($payload['municipality_id'] ?? 0),
            'posto_id' => isset($payload['posto_id']) && $payload['posto_id'] !== '' ? (int) $payload['posto_id'] : null,
            'suco_id' => (int) ($payload['suco_id'] ?? 0),
            'aldeia_id' => (int) ($payload['aldeia_id'] ?? 0),
        ];

        if (! $this->policy->performScopedAction($user, 'create_citizen_draft', $region)) {
            return $this->recordResult($user, $device, $opId, 'rejected', ['status' => 'rejected', 'reason' => 'OUT_OF_CURRENT_SCOPE'], $op['device_claimed_at'] ?? null);
        }

        $citizen = $this->citizens->register($payload, $user, $op['device_claimed_at'] ?? null);
        $device->update(['last_sync_at' => now()]);

        return $this->recordResult($user, $device, $opId, 'synced', [
            'status' => 'synced',
            'citizen_id' => $citizen->id,
            'internal_code' => $citizen->internal_code,
        ], $op['device_claimed_at'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $responsePayload
     * @return array<string, mixed>
     */
    private function recordResult(
        User $user,
        OfflineDevice $device,
        string $opId,
        string $status,
        array $responsePayload,
        ?string $deviceClaimedAt,
    ): array {
        OfflineSyncOperation::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'client_operation_id' => $opId,
            'operation_type' => 'citizen_draft_submit',
            'status' => $status,
            'response_payload' => $responsePayload,
            'device_claimed_at' => $deviceClaimedAt,
            'server_received_at' => now(),
        ]);

        return $responsePayload;
    }
}
