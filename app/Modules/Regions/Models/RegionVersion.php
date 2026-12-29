<?php

namespace App\Modules\Regions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegionVersion extends Model
{
    protected $fillable = ['version_code', 'source_title', 'source_url', 'is_active', 'published_at'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'published_at' => 'datetime'];
    }

    public function municipalities(): HasMany
    {
        return $this->hasMany(Municipality::class);
    }
}
