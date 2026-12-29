<?php

namespace App\Modules\Households\Models;

use App\Modules\Citizens\Models\Citizen;
use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\Posto;
use App\Modules\Regions\Models\Suco;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Household extends Model
{
    protected $fillable = [
        'household_code', 'municipality_id', 'posto_id', 'suco_id', 'aldeia_id',
        'head_citizen_id', 'status', 'lock_version', 'created_by', 'updated_by',
    ];

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function posto(): BelongsTo
    {
        return $this->belongsTo(Posto::class);
    }

    public function suco(): BelongsTo
    {
        return $this->belongsTo(Suco::class);
    }

    public function aldeia(): BelongsTo
    {
        return $this->belongsTo(Aldeia::class);
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(Citizen::class, 'head_citizen_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(HouseholdMembership::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->hasMany(HouseholdMembership::class)->where('status', 'active');
    }
}
