<?php

namespace App\Modules\Verification\Models;

use App\Models\User;
use App\Modules\Citizens\Models\Citizen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationCase extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['citizen_id', 'action', 'actor_id', 'reason', 'citizen_lock_version'];

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
