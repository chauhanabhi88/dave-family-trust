<?php

namespace Modules\Member\Services;

use Illuminate\Support\Str;
use Modules\Core\Models\Activities;

/**
 * Records admin actions on members in the activity log.
 */
class MemberActivity
{
    public function log(int $adminId, string $action, string $message): void
    {
        Activities::create([
            'admin_id' => $adminId,
            'ip_address' => request()->ip() ?: '127.0.0.1',
            'module' => 'member',
            'action' => config('member.activity.'.$action),
            'message' => Str::limit($message, 250),
        ]);
    }
}
