<?php

namespace Modules\Member\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Services\MemberPhotos;

/**
 * Removes photo folders left behind by change requests that are no longer waiting.
 */
class PrunePendingFiles extends Command
{
    protected $signature = 'member:prune-pending-files {--days=30 : Age in days before a folder with no request is removed}';

    protected $description = 'Delete pending member photos whose change request is no longer pending';

    public function handle(MemberPhotos $photos): int
    {
        $disk = Storage::disk(MemberPhotos::DISK);
        $cutoff = now()->subDays((int) $this->option('days'))->getTimestamp();
        $removed = 0;

        foreach ($disk->directories('member/pending') as $folder) {
            $request = MemberChangeRequest::find((int) basename($folder));

            if ($request?->isPending()) {
                continue;
            }

            // Without a request the folder may belong to a save that is still running.
            $newest = collect($disk->allFiles($folder))->map(fn (string $file) => $disk->lastModified($file))->max() ?? 0;
            if (! $request && $newest > $cutoff) {
                continue;
            }

            $photos->deleteFolder($folder);
            $removed++;
        }

        $this->info("Removed {$removed} pending photo folder(s).");

        return self::SUCCESS;
    }
}
