<?php

namespace Modules\Website\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Website\Models\Concerns\HasWebsiteScopes;

class TravelDistance extends Model
{
    use HasWebsiteScopes;

    protected $table = 'travel_distance';

    protected $fillable = ['city', 'distance_km', 'sort_order', 'status'];

    protected $casts = [
        'distance_km' => 'integer',
    ];
}
