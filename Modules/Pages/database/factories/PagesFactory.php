<?php

namespace Modules\Pages\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Pages\Models\Pages;

/**
 * Creates the page together with its `en` translation.
 *
 * @extends Factory<Pages>
 */
class PagesFactory extends Factory
{
    protected $model = Pages::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => Str::slug(fake()->unique()->words(3, true)),
            'status' => config('core.enabled'),
            'page_type' => Pages::TYPE_GENERAL,
            'sort_order' => 0,
            'show_in_menu' => config('core.no'),
            'show_in_quick_links' => config('core.no'),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Pages $page) {
            if (! DB::table('pages_translation')->where('page_id', $page->id)->exists()) {
                DB::table('pages_translation')->insert([
                    'page_id' => $page->id,
                    'locale' => 'en',
                    'title' => Str::headline($page->slug),
                    'body' => '<p>'.fake()->sentence().'</p>',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function knowledge(): static
    {
        return $this->state(['page_type' => Pages::TYPE_KNOWLEDGE]);
    }

    public function policy(): static
    {
        return $this->state(['page_type' => Pages::TYPE_POLICY]);
    }

    public function inMenu(): static
    {
        return $this->state(['show_in_menu' => config('core.yes')]);
    }

    public function disabled(): static
    {
        return $this->state(['status' => config('core.disabled')]);
    }

    public function withPdf(int $size = 120000): static
    {
        return $this->state(fn () => [
            'pdf_file' => 'pages/pdf/'.fake()->uuid().'.pdf',
            'pdf_size' => $size,
        ]);
    }
}
