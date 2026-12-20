<?php

namespace Modules\Website\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Website\Models\Concerns\HasWebsiteScopes;

class ImportantDate extends Model
{
    use HasWebsiteScopes, SoftDeletes;

    protected $table = 'important_date';

    protected $fillable = ['date_label', 'title', 'description', 'event_date', 'sort_order', 'status'];

    protected $casts = [
        'event_date' => 'date',
    ];
}
