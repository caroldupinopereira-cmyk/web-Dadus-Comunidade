<?php

namespace App\Modules\Regions\Models;

use Illuminate\Database\Eloquent\Model;

class RegionAlias extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['entity_type', 'entity_id', 'alias_name', 'alias_normalized', 'source_note'];
}
