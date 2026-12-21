<?php

namespace Modules\Management\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Management\Models\Concerns\HasPhoto;
use Modules\Website\Models\Concerns\HasWebsiteScopes;

class Trustee extends Model
{
    use HasPhoto, HasWebsiteScopes, SoftDeletes;

    protected $table = 'trustee';

    protected $fillable = [
        'name', 'designation', 'mobile', 'photo', 'photo_thumb', 'show_on_home', 'sort_order', 'status',
    ];

    protected $casts = [
        'show_on_home' => 'integer',
        'sort_order' => 'integer',
        'status' => 'integer',
    ];

    /**
     * Trustees flagged for the home page welcome section.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOnHome(Builder $query): Builder
    {
        return $query->where($this->getTable().'.show_on_home', config('core.yes'));
    }
}
