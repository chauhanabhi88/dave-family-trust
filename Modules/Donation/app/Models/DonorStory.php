<?php

namespace Modules\Donation\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Database\Factories\DonorStoryFactory;

/**
 * Public "Donors" content. Display only, never a financial record.
 */
class DonorStory extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'donor_story';

    protected $fillable = [
        'source', 'donation_id', 'donor_name', 'city', 'photo', 'photo_thumb', 'amount', 'show_amount',
        'donation_date', 'purpose', 'story', 'consent_confirmed', 'consent_recorded_by', 'consent_recorded_at',
        'is_featured', 'sort_order', 'status', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'source' => 'integer',
        'donation_id' => 'integer',
        'amount' => 'decimal:2',
        'show_amount' => 'integer',
        'donation_date' => 'date',
        'consent_confirmed' => 'integer',
        'consent_recorded_at' => 'datetime',
        'is_featured' => 'integer',
        'sort_order' => 'integer',
        'status' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (DonorStory $story) {
            // Nothing is published without recorded consent.
            if ((int) $story->consent_confirmed !== (int) config('core.yes')) {
                $story->status = config('core.disabled');
            }

            if ((int) $story->source === config('donation.story_sources.website')) {
                if ((int) $story->donation?->consent_show_amount !== (int) config('core.yes')) {
                    $story->show_amount = config('core.no');
                }
            }
        });

        static::forceDeleted(function (DonorStory $story) {
            Storage::disk('public')->delete(array_filter([$story->photo, $story->photo_thumb]));
        });
    }

    /**
     * @return BelongsTo<Donation, $this>
     */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class, 'donation_id');
    }

    public function isFromDonation(): bool
    {
        return (int) $this->source === config('donation.story_sources.website');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', config('core.enabled'))->where('consent_confirmed', config('core.yes'));
    }

    /**
     * Published stories in the order the website lists them: featured first.
     */
    public function scopeForWall(Builder $query): Builder
    {
        return $query->published()
            ->orderByRaw('is_featured = ? desc', [config('core.yes')])
            ->orderBy('sort_order')
            ->orderByDesc('donation_date')
            ->orderByDesc('id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    protected function publicName(): Attribute
    {
        return Attribute::get(fn () => $this->donor_name);
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo ? Storage::disk('public')->url($this->photo) : null);
    }

    protected function thumbUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo_thumb ? Storage::disk('public')->url($this->photo_thumb) : null);
    }

    /**
     * "Donated in March 2026 · ₹5,000"; the amount only when the donor agreed.
     */
    protected function metaLabel(): Attribute
    {
        return Attribute::get(fn () => implode(' · ', array_filter([
            $this->donation_date ? trans('donation::frontend.donated_in', ['month' => $this->donation_date->format('F Y')]) : null,
            $this->amount_label,
        ])) ?: null);
    }

    protected function amountLabel(): Attribute
    {
        return Attribute::get(fn () => (int) $this->show_amount === (int) config('core.yes') && $this->amount !== null
            ? format_inr((float) $this->amount)
            : null);
    }

    protected static function newFactory(): DonorStoryFactory
    {
        return DonorStoryFactory::new();
    }
}
