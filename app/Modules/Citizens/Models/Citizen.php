<?php

namespace App\Modules\Citizens\Models;

use App\Modules\Households\Models\HouseholdMembership;
use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\Posto;
use App\Modules\Regions\Models\Suco;
use App\Modules\Verification\Models\VerificationCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Citizen extends Model
{
    protected $fillable = [
        'internal_code', 'legal_name', 'legal_name_normalized', 'dob', 'dob_unknown', 'dob_unknown_reason', 'gender',
        'bi_encrypted', 'bi_masked', 'bi_hmac', 'electoral_number_encrypted', 'electoral_number_masked',
        'phone_encrypted', 'address_landmark',
        'municipality_id', 'posto_id', 'suco_id', 'aldeia_id',
        'lifecycle_status', 'review_status', 'duplicate_flag', 'submission_source', 'merged_into_id',
        'submitted_by', 'last_updated_by', 'verified_by', 'verified_at',
        'archived_by', 'archived_at', 'archive_reason',
        'lock_version', 'device_claimed_at', 'server_received_at',
    ];

    protected $hidden = [
        'bi_encrypted',
        'bi_hmac',
        'electoral_number_encrypted',
        'phone_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'dob_unknown' => 'boolean',
            'verified_at' => 'datetime',
            'archived_at' => 'datetime',
            'device_claimed_at' => 'datetime',
            'server_received_at' => 'datetime',
        ];
    }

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

    public function activeMembership(): HasOne
    {
        return $this->hasOne(HouseholdMembership::class)->where('status', 'active');
    }

    public function verificationCases(): HasMany
    {
        return $this->hasMany(VerificationCase::class)->latest('id');
    }

    /**
     * @return array{municipality_id: int|null, posto_id: int|null, suco_id: int|null, aldeia_id: int|null}
     */
    public function regionArray(): array
    {
        return [
            'municipality_id' => $this->municipality_id,
            'posto_id' => $this->posto_id,
            'suco_id' => $this->suco_id,
            'aldeia_id' => $this->aldeia_id,
        ];
    }
}
