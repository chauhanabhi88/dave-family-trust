<?php

namespace Modules\Website\Http\Controllers\Backend;

use Modules\Block\Database\Seeders\HomeWelcomeBlockSeeder;
use Modules\Block\Models\Block;
use Modules\Core\Http\Controllers\BackendController;

class WelcomeController extends BackendController
{
    /**
     * Sidebar shortcut to the home welcome message: opens the block editor, re-creating the
     * block first if it was deleted.
     */
    public function edit()
    {
        try {
            $block = Block::where('slug', 'home-welcome')->first();

            if (! $block) {
                (new HomeWelcomeBlockSeeder)->run();
                $block = Block::where('slug', 'home-welcome')->firstOrFail();
            }

            return redirect()->route('admin.block.edit', updateUrlParams([$block->id]));
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }
}
