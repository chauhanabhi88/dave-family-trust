<?php

namespace Modules\Block\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Block\Models\Block;

/**
 * The block behind the home page welcome message. Running it again never overwrites text the
 * Trust has edited.
 */
class HomeWelcomeBlockSeeder extends Seeder
{
    public function run(): void
    {
        $block = Block::firstOrCreate(['slug' => 'home-welcome'], ['is_enabled' => config('core.enabled')]);

        $exists = DB::table('cms_block_translation')->where(['block_id' => $block->id, 'locale' => 'en'])->exists();

        if (! $exists) {
            DB::table('cms_block_translation')->insert([
                'block_id' => $block->id,
                'locale' => 'en',
                'title' => 'Welcome to our parivar',
                'content' => '<p>Welcome to the official website of our parivar trust. Edit this message from the admin panel.</p>',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
