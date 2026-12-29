<?php

namespace App\Modules\Reports\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportJob extends Model
{
    protected $fillable = [
        'requester_id', 'report_type', 'format', 'filters', 'whitelisted_columns',
        'snapshot_at', 'status', 'storage_path', 'file_size', 'expires_at', 'error_message',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'whitelisted_columns' => 'array',
            'snapshot_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
