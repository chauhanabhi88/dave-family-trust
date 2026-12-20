<?php

namespace Modules\Website\Console;

use Illuminate\Console\Command;
use Modules\Website\Models\VisitorSession;

class PruneVisitors extends Command
{
    protected $signature = 'website:prune-visitors';

    protected $description = 'Delete visitor sessions last seen more than 24 hours ago';

    public function handle(): int
    {
        $deleted = VisitorSession::where('last_seen_at', '<', now()->subDay())->delete();

        $this->info("Removed {$deleted} visitor session(s).");

        return self::SUCCESS;
    }
}
