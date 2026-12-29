<?php

namespace App\Modules\Regions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aldeia extends Model
{
    protected $fillable = ['suco_id', 'code', 'name_source', 'printed_ordinal', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function suco(): BelongsTo
    {
        return $this->belongsTo(Suco::class);
    }
}
