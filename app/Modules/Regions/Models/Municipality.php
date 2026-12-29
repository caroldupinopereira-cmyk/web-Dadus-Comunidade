<?php

namespace App\Modules\Regions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Municipality extends Model
{
    protected $fillable = ['region_version_id', 'code', 'name_source', 'kind', 'source_annex', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(RegionVersion::class, 'region_version_id');
    }

    public function postos(): HasMany
    {
        return $this->hasMany(Posto::class);
    }

    public function sucos(): HasMany
    {
        return $this->hasMany(Suco::class);
    }
}
