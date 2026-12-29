<?php

namespace App\Modules\Regions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Posto extends Model
{
    protected $fillable = ['municipality_id', 'code', 'name_source', 'source_page', 'review_status', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function sucos(): HasMany
    {
        return $this->hasMany(Suco::class);
    }
}
