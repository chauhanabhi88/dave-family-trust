<?php

namespace Modules\Donation\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Models\DonorStory;
use Modules\Donation\Services\DonationImages;
use Modules\User\Models\User;
use Throwable;

/**
 * Create or edit a story from the Donor Stories screen.
 */
class SaveDonorStory
{
    public function __construct(private DonationImages $images) {}

    /**
     * @param  array<string, mixed>  $data  validated form values, donation_date as Y-m-d or null
     */
    public function __invoke(?DonorStory $story, array $data, ?UploadedFile $photo, bool $removePhoto, ?User $by): DonorStory
    {
        $story ??= new DonorStory(['source' => config('donation.story_sources.manual'), 'created_by' => $by?->id]);
        $yes = (int) config('core.yes');

        $values = [
            'donor_name' => trim(strip_tags((string) $data['donor_name'])),
            'city' => trim(strip_tags((string) ($data['city'] ?? ''))) ?: null,
            'purpose' => trim(strip_tags((string) ($data['purpose'] ?? ''))) ?: null,
            'story' => trim(strip_tags((string) ($data['story'] ?? ''))) ?: null,
            'show_amount' => (int) ($data['show_amount'] ?? config('core.no')),
            'is_featured' => (int) ($data['is_featured'] ?? config('core.no')),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'status' => (int) $data['status'],
            'updated_by' => $by?->id,
        ];

        // A website donation's amount, date and consent come from the donation itself.
        if (! $story->isFromDonation()) {
            $values['amount'] = $data['amount'] ?? null;
            $values['donation_date'] = $data['donation_date'] ?? null;

            $consent = (int) ($data['consent_confirmed'] ?? 0) === $yes;
            $values['consent_confirmed'] = $consent ? $yes : config('core.no');
            if (! $consent) {
                $values['consent_recorded_by'] = null;
                $values['consent_recorded_at'] = null;
            } elseif (! $story->consent_recorded_at) {
                $values['consent_recorded_by'] = $by?->id;
                $values['consent_recorded_at'] = now();
            }
        }

        $old = array_values(array_filter([$story->photo, $story->photo_thumb]));
        $new = [];
        if ($photo) {
            $new = $this->images->storeStoryPhoto($photo);
            $values = array_merge($values, $new);
        } elseif ($removePhoto) {
            $values = array_merge($values, ['photo' => null, 'photo_thumb' => null]);
        }

        try {
            $story->fill($values)->save();
        } catch (Throwable $e) {
            Storage::disk('public')->delete(array_values($new));

            throw $e;
        }

        if ($photo || $removePhoto) {
            Storage::disk('public')->delete($old);
        }
        Cache::forget('donation.wall');

        return $story;
    }
}
