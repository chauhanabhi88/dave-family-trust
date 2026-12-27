<?php

namespace Modules\Donation\Actions;

use Illuminate\Support\Facades\Cache;
use LogicException;
use Modules\Donation\Models\Donation;
use Modules\Donation\Models\DonorStory;
use Modules\Donation\Services\DonationImages;
use Modules\User\Models\User;

/**
 * A public story from a verified donation whose donor agreed. One story per donation.
 */
class CreateStoryFromDonation
{
    public function __construct(private DonationImages $images) {}

    /**
     * @param  array<string, mixed>  $fields  donor_name, city, purpose, story, show_amount, is_featured, use_photo
     */
    public function __invoke(Donation $donation, array $fields, User $by): DonorStory
    {
        if (! $donation->canHaveStory()) {
            throw new LogicException('This donation cannot have a donor story.');
        }

        $story = DonorStory::withTrashed()->firstOrNew(['donation_id' => $donation->id]);
        if ($story->exists && ! $story->trashed()) {
            return $story;
        }
        $story->deleted_at = null;

        $yes = (int) config('core.yes');
        $text = trim(strip_tags((string) (array_key_exists('story', $fields) ? $fields['story'] : $donation->donor_message)));

        $story->fill([
            'source' => config('donation.story_sources.website'),
            'donor_name' => trim((string) ($fields['donor_name'] ?? '')) ?: $donation->donor_name,
            // Public, so only what the admin typed: never taken from the donor's address.
            'city' => trim((string) ($fields['city'] ?? '')) ?: null,
            'purpose' => trim((string) ($fields['purpose'] ?? '')) ?: null,
            'story' => mb_substr($text, 0, 500) ?: null,
            'amount' => $donation->amount,
            'show_amount' => (int) ($fields['show_amount'] ?? 0) === $yes ? $yes : config('core.no'),
            'donation_date' => $donation->payment_date,
            'consent_confirmed' => $yes,
            'consent_recorded_by' => $by->id,
            'consent_recorded_at' => now(),
            'is_featured' => (int) ($fields['is_featured'] ?? 0) === $yes ? $yes : config('core.no'),
            'status' => config('core.enabled'),
            'created_by' => $by->id,
        ]);

        if (! empty($fields['use_photo']) && $donation->donor_photo_path && ! $story->photo) {
            $story->fill($this->images->publishDonorPhoto($donation->donor_photo_path) ?? []);
        }

        $story->save();
        Cache::forget('donation.wall');

        return $story;
    }
}
