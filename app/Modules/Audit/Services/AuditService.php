<?php

namespace App\Modules\Audit\Services;

use App\Models\User;
use App\Modules\Audit\Models\AuditLog;
use Illuminate\Support\Str;

class AuditService
{
    /**
     * Sensitive keys that must never be persisted into audit metadata.
     *
     * @var array<int, string>
     */
    private const FORBIDDEN_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'remember_token',
        'bi',
        'bi_full',
        'bi_number',
        'electoral_number',
        'electoral_number_full',
    ];

    /**
     * Record an append-only audit event with sensitive-key scrubbing.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        string $action,
        ?User $actor,
        string $outcome,
        ?string $targetType = null,
        ?int $targetId = null,
        ?int $scopeMunicipalityId = null,
        array $metadata = [],
        ?string $correlationId = null,
    ): AuditLog {
        return AuditLog::create([
            'actor_id' => $actor?->id,
            'actor_role_code' => $actor?->activeRoleCode(),
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'scope_municipality_id' => $scopeMunicipalityId,
            'outcome' => $outcome,
            'correlation_id' => $correlationId ?? (string) Str::uuid(),
            'metadata' => $this->scrubMetadata($metadata),
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private function scrubMetadata(array $metadata): array
    {
        $clean = [];
        foreach ($metadata as $key => $value) {
            if (in_array(strtolower((string) $key), self::FORBIDDEN_KEYS, true)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->scrubMetadata($value) : $value;
        }

        return $clean;
    }
}
