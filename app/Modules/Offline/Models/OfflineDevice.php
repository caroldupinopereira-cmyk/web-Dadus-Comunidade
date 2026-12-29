<?php

namespace App\Modules\Offline\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfflineDevice extends Model
{
    protected $fillable = [
        'user_id', 'device_uuid_hash', 'device_label', 'is_shared_device',
        'provisioned_at', 'offline_expires_at', 'revoked_at', 'last_sync_at',
    ];

    protected function casts(): array
    {
        return [
            'is_shared_device' => 'boolean',
            'provisioned_at' => 'datetime',
            'offline_expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_sync_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isValidForOffline(): bool
    {
        return ! $this->is_shared_device
            && $this->revoked_at === null
            && $this->offline_expires_at->isFuture();
    }
}
