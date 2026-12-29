<?php

namespace App\Modules\Regions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Suco extends Model
{
    protected $fillable = [
        'municipality_id', 'posto_id', 'code', 'name_source', 'printed_ordinal',
        'declared_aldeia_count', 'source_page', 'relation_source_type',
        'relation_source_url', 'review_note', 'review_status', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function posto(): BelongsTo
    {
        return $this->belongsTo(Posto::class);
    }

    public function aldeias(): HasMany
    {
        return $this->hasMany(Aldeia::class);
    }
}
