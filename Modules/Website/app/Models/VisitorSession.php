<?php

namespace Modules\Website\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorSession extends Model
{
    protected $table = 'visitor_session';

    public $timestamps = false;

    protected $fillable = ['session_hash', 'last_seen_at', 'created_at'];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'created_at' => 'datetime',
    ];
}
