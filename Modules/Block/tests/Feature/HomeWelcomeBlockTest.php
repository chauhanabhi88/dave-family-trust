<?php

use Illuminate\Support\Facades\DB;
use Modules\Block\Database\Seeders\HomeWelcomeBlockSeeder;
use Modules\Block\Models\Block;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function blockForm(string $slug, array $overrides = []): array
{
    return array_merge([
        'slug' => $slug,
        'is_enabled' => 'on',
        'en' => ['title' => 'Edited title', 'content' => '<p>Edited body</p>'],
    ], $overrides);
}

it('seeds the welcome block and translation once', function () {
    $this->seed(HomeWelcomeBlockSeeder::class);

    $block = Block::where('slug', 'home-welcome')->firstOrFail();
    expect($block->is_enabled)->toBe(1)
        ->and(DB::table('cms_block_translation')->where('block_id', $block->id)->where('locale', 'en')->count())->toBe(1);
});

it('does not overwrite text the Trust has edited when the seeder runs again', function () {
    $this->seed(HomeWelcomeBlockSeeder::class);
    $block = Block::where('slug', 'home-welcome')->firstOrFail();
    DB::table('cms_block_translation')->where('block_id', $block->id)->update(['title' => 'Our own words']);
    $block->update(['is_enabled' => 2]);

    $this->seed(HomeWelcomeBlockSeeder::class);

    expect(DB::table('cms_block_translation')->where('block_id', $block->id)->value('title'))->toBe('Our own words')
        ->and($block->fresh()->is_enabled)->toBe(2)
        ->and(Block::where('slug', 'home-welcome')->count())->toBe(1);
});

it('keeps the home-welcome slug when a new slug is posted', function () {
    actingAsAdmin();
    $this->seed(HomeWelcomeBlockSeeder::class);
    $block = Block::where('slug', 'home-welcome')->firstOrFail();

    $this->put(route('admin.block.update', $block->id), blockForm('something-else'))->assertRedirect();

    expect($block->fresh()->slug)->toBe('home-welcome');
});

it('shows the slug read-only with help text for the welcome block', function () {
    actingAsAdmin();
    $this->seed(HomeWelcomeBlockSeeder::class);
    $block = Block::where('slug', 'home-welcome')->firstOrFail();

    $this->get(route('admin.block.edit', $block->id))
        ->assertOk()
        ->assertSee('readonly', false)
        ->assertSee('Shown on the home page');
});

it('lets other blocks change their slug and keeps their editable field', function () {
    actingAsAdmin();
    $other = Block::create(['slug' => 'footer-note', 'is_enabled' => 1]);
    DB::table('cms_block_translation')->insert(['block_id' => $other->id, 'locale' => 'en', 'title' => 'Footer', 'content' => 'x', 'created_at' => now(), 'updated_at' => now()]);

    $this->put(route('admin.block.update', $other->id), blockForm('footer-note-2'))->assertRedirect();
    expect($other->fresh()->slug)->toBe('footer-note-2');

    $this->get(route('admin.block.edit', $other->id))->assertOk()->assertDontSee('Shown on the home page');
});
