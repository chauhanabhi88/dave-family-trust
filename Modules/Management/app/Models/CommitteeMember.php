<?php

namespace Modules\Management\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Management\Models\Concerns\HasPhoto;
use Modules\Website\Models\Concerns\HasWebsiteScopes;

class CommitteeMember extends Model
{
    use HasPhoto, HasWebsiteScopes;

    protected $table = 'committee_member';

    protected $fillable = [
        'committee_id', 'name', 'role', 'mobile', 'photo', 'photo_thumb', 'sort_order', 'status',
    ];

    protected $casts = [
        'committee_id' => 'integer',
        'sort_order' => 'integer',
        'status' => 'integer',
    ];

    /**
     * @return BelongsTo<Committee, $this>
     */
    public function committee(): BelongsTo
    {
        return $this->belongsTo(Committee::class);
    }
}
