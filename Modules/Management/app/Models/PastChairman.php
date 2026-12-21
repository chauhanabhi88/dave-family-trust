<?php

namespace Modules\Management\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Management\Models\Concerns\HasPhoto;
use Modules\Website\Models\Concerns\HasWebsiteScopes;

class PastChairman extends Model
{
    use HasPhoto, HasWebsiteScopes, SoftDeletes;

    protected $table = 'past_chairman';

    protected $fillable = [
        'name', 'designation', 'mobile', 'photo', 'photo_thumb', 'sort_order', 'status',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'status' => 'integer',
    ];
}
