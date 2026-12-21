<?php

namespace Modules\Management\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Website\Models\Concerns\HasWebsiteScopes;

class Committee extends Model
{
    use HasWebsiteScopes, SoftDeletes;

    protected $table = 'committee';

    protected $fillable = [
        'name', 'slug', 'description', 'meta_title', 'meta_description', 'sort_order', 'status',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'status' => 'integer',
    ];

    /**
     * @return HasMany<CommitteeMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(CommitteeMember::class)->orderBy('sort_order')->orderBy('id');
    }
}
