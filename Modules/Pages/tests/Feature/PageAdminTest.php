<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Language\Database\Seeders\LanguageDatabaseSeeder;
use Modules\Pages\Models\Pages;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function pageForm(string $slug, array $overrides = []): array
{
    return array_merge([
        'slug' => $slug,
        'status' => 'on',
        'page_type' => 2,
        'en' => ['title' => 'Our History', 'body' => '<p lang="gu">અમારો ઇતિહાસ</p>'],
    ], $overrides);
}

beforeEach(function () {
    Storage::fake('public');
    actingAsAdmin();
});

it('has the knowledge columns with safe defaults', function () {
    expect(Schema::hasColumns('pages', ['page_type', 'pdf_file', 'pdf_size', 'pdf_label', 'sort_order', 'show_in_menu', 'show_in_quick_links', 'share_image']))->toBeTrue();

    $page = Pages::create(['slug' => 'legacy', 'status' => 1])->fresh();

    expect($page->page_type)->toBe(1)
        ->and($page->show_in_menu)->toBe(2)
        ->and($page->show_in_quick_links)->toBe(2)
        ->and($page->sort_order)->toBe(0);
});

it('renders the create and edit forms with the new fields', function () {
    $this->get(route('admin.page.create'))->assertOk()->assertSee('name="page_type"', false)->assertSee('name="pdf_file"', false);

    $page = Pages::factory()->knowledge()->create();
    $this->get(route('admin.page.edit', $page->id))->assertOk()->assertSee('name="share_image"', false);
});

it('stores a knowledge page with a pdf', function () {
    $this->post(route('admin.page.store'), pageForm('our-history', [
        'show_in_menu' => 1,
        'pdf_file' => UploadedFile::fake()->create('history.pdf', 120, 'application/pdf'),
    ]))->assertRedirect();

    $page = Pages::where('slug', 'our-history')->firstOrFail();
    Storage::disk('public')->assertExists($page->pdf_file);
    expect($page->page_type)->toBe(2)->and($page->pdf_size)->toBeGreaterThan(0)->and($page->show_in_menu)->toBe(1);
});

it('deletes the old pdf when it is replaced or removed', function () {
    $this->post(route('admin.page.store'), pageForm('our-history', ['pdf_file' => UploadedFile::fake()->create('a.pdf', 50, 'application/pdf')]));
    $page = Pages::where('slug', 'our-history')->firstOrFail();
    $old = $page->pdf_file;

    $this->put(route('admin.page.update', $page->id), pageForm('our-history', ['pdf_file' => UploadedFile::fake()->create('b.pdf', 50, 'application/pdf')]))->assertRedirect();
    Storage::disk('public')->assertMissing($old);
    $new = $page->fresh()->pdf_file;
    Storage::disk('public')->assertExists($new);

    $this->put(route('admin.page.update', $page->id), pageForm('our-history', ['remove_pdf' => 1]))->assertRedirect();
    Storage::disk('public')->assertMissing($new);
    expect($page->fresh()->pdf_file)->toBeNull()->and($page->fresh()->pdf_size)->toBeNull();
});

it('keeps the existing pdf when a page is saved without a new file', function () {
    $this->post(route('admin.page.store'), pageForm('our-history', ['pdf_file' => UploadedFile::fake()->create('a.pdf', 50, 'application/pdf')]));
    $page = Pages::where('slug', 'our-history')->firstOrFail();
    $file = $page->pdf_file;

    $this->put(route('admin.page.update', $page->id), pageForm('our-history'))->assertRedirect();

    expect($page->fresh()->pdf_file)->toBe($file);
    Storage::disk('public')->assertExists($file);
});

it('rejects a non-pdf and an oversized pdf', function () {
    $this->post(route('admin.page.store'), pageForm('a', ['pdf_file' => UploadedFile::fake()->image('x.jpg')]))->assertSessionHasErrors('pdf_file');

    setModuleSettings('website', ['pdf_max_kb' => 100]);
    $this->post(route('admin.page.store'), pageForm('b', ['pdf_file' => UploadedFile::fake()->create('big.pdf', 500, 'application/pdf')]))->assertSessionHasErrors('pdf_file');

    expect(Pages::count())->toBe(0);
});

it('resizes the share image to 1200x630', function () {
    $this->post(route('admin.page.store'), pageForm('our-history', ['share_image' => UploadedFile::fake()->image('s.jpg', 2400, 2400)]))->assertRedirect();

    $page = Pages::where('slug', 'our-history')->firstOrFail();
    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($page->share_image));
    expect([$width, $height])->toBe([1200, 630]);
});

it('still saves a page from a form that has none of the new fields', function () {
    $this->post(route('admin.page.store'), ['slug' => 'plain', 'status' => 'on', 'en' => ['title' => 'Plain', 'body' => '<p>x</p>']])->assertRedirect();

    $page = Pages::where('slug', 'plain')->firstOrFail();
    expect($page->page_type)->toBe(1)->and($page->show_in_menu)->toBe(2);
});

it('lists only knowledge pages on the sort page and saves the order', function () {
    $a = Pages::factory()->knowledge()->create(['sort_order' => 1]);
    $b = Pages::factory()->knowledge()->create(['sort_order' => 2]);
    $general = Pages::factory()->create(['slug' => 'about-general']);

    $this->get(route('admin.page.sort'))->assertOk()->assertSee($a->slug === '' ? 'x' : 'data-id="'.$a->id.'"', false)->assertDontSee('data-id="'.$general->id.'"', false);

    $this->post(route('admin.page.sort.save'), ['order' => [$b->id, $a->id]])->assertOk();
    expect($b->fresh()->sort_order)->toBe(1)->and($a->fresh()->sort_order)->toBe(2);

    $this->postJson(route('admin.page.sort.save'), ['order' => [$a->id, $general->id]])->assertStatus(422);
});

it('needs the edit permission to reorder pages', function () {
    actingAsAdmin(['admin.dashboard.index']);

    $this->get(route('admin.page.sort'))->assertForbidden();
});

it('shows the title, body and meta fields and saves the body once a language exists', function () {
    $this->seed(LanguageDatabaseSeeder::class);
    $this->seed(LanguageDatabaseSeeder::class);
    $page = Pages::factory()->knowledge()->create(['slug' => 'naivadya']);

    $this->get(route('admin.page.create'))->assertOk()->assertSee('name="en[body]"', false);
    $this->get(route('admin.page.edit', $page->id))
        ->assertOk()
        ->assertSee('name="en[title]"', false)
        ->assertSee('name="en[body]"', false)
        ->assertSee('name="en[meta_description]"', false);

    $this->put(route('admin.page.update', $page->id), pageForm('naivadya', ['en' => ['title' => 'Naivadya', 'body' => '<p>નૈવેદ્ય</p>']]))->assertRedirect();

    expect(DB::table('pages_translation')->where('page_id', $page->id)->where('locale', 'en')->value('body'))->toBe('<p>નૈવેદ્ય</p>');
});
