<?php

use Modules\Donation\Models\DonorStory;
use Modules\Donation\Repositories\DonorStoryRepository;

// The live site caches to disk, where a cached model cannot be read back.
it('still lists the donors when they come from the cache', function () {
    DonorStory::factory()->manual()->create(['donor_name' => 'Kanji Bhai', 'donation_date' => '2026-05-10']);
    $repository = app(DonorStoryRepository::class);

    $repository->forWall(8);
    $cached = $repository->forWall(8);

    expect($cached)->toHaveCount(1)
        ->and($cached->first())->toBeInstanceOf(DonorStory::class)
        ->and($cached->first()->donor_name)->toBe('Kanji Bhai')
        ->and($cached->first()->donation_date->format('d-m-Y'))->toBe('10-05-2026')
        ->and(config('cache.stores.array.serialize'))->toBeTrue();
});
