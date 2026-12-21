<?php

namespace Modules\Donation\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Core\Models\Activities;
use Modules\Donation\Models\Donation;

/**
 * What admins did to a donation, in the activity log. Each message carries the reference so
 * the timeline of one donation can be read back.
 */
class DonationActivity
{
    public function log(int $adminId, Donation $donation, string $message): void
    {
        Activities::create([
            'admin_id' => $adminId,
            'ip_address' => request()->ip() ?: '127.0.0.1',
            'module' => 'donation',
            'action' => config('core.update'),
            'message' => Str::limit($donation->reference.': '.$message, 250),
        ]);
    }

    /**
     * @return Collection<int, Activities>
     */
    public function for(Donation $donation): Collection
    {
        return Activities::query()
            ->where('module', 'donation')
            ->where('message', 'like', $donation->reference.':%')
            ->orderBy('id')
            ->get();
    }
}
