<?php

namespace App\Modules\Offline\Models;

use Illuminate\Database\Eloquent\Model;

class OfflineSyncOperation extends Model
{
    public const CREATED_AT = null;

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'device_id', 'client_operation_id', 'operation_type',
        'status', 'response_payload', 'device_claimed_at', 'server_received_at',
    ];

    protected function casts(): array
    {
        return [
            'response_payload' => 'array',
            'device_claimed_at' => 'datetime',
            'server_received_at' => 'datetime',
        ];
    }
}
