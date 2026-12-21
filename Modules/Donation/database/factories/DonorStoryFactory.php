<?php

namespace Modules\Donation\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Donation\Models\Donation;
use Modules\Donation\Models\DonorStory;

/**
 * @extends Factory<DonorStory>
 */
class DonorStoryFactory extends Factory
{
    protected $model = DonorStory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source' => config('donation.story_sources.manual'),
            'donor_name' => fake()->name(),
            'city' => 'Surat',
            'purpose' => 'Temple renovation',
            'story' => 'A few words about the donation.',
            'donation_date' => now()->toDateString(),
            'consent_confirmed' => config('core.yes'),
            'status' => config('core.enabled'),
        ];
    }

    public function manual(): static
    {
        return $this->state(fn () => ['source' => config('donation.story_sources.manual'), 'donation_id' => null]);
    }

    public function fromDonation(?Donation $donation = null): static
    {
        return $this->state(fn () => [
            'source' => config('donation.story_sources.website'),
            'donation_id' => $donation?->id ?? Donation::factory()->verified()->withConsent(),
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['status' => config('core.disabled')]);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => config('core.yes')]);
    }

    public function withPhoto(): static
    {
        return $this->state(function () {
            $name = Str::random(20).'.webp';

            return ['photo' => 'donation/donors/test/'.$name, 'photo_thumb' => 'donation/donors/test/thumbnails/'.$name];
        });
    }
}
