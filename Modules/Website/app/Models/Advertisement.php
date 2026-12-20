<?php

namespace Modules\Website\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Modules\Website\Models\Concerns\HasWebsiteScopes;

class Advertisement extends Model
{
    use HasWebsiteScopes, SoftDeletes;

    public const LIVE = 'live';

    public const SCHEDULED = 'scheduled';

    public const EXPIRED = 'expired';

    protected $table = 'advertisement';

    protected $fillable = [
        'title', 'advertiser_name', 'image', 'image_thumb', 'link_url', 'start_date', 'end_date', 'sort_order', 'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    /**
     * Today's date in the Trust's time zone: an ad runs from its start date to its end date inclusive.
     */
    public static function today(): string
    {
        return now(config('website.timezone', 'Asia/Kolkata'))->toDateString();
    }

    /**
     * Enabled advertisements whose start and end dates include today.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeLive(Builder $query): Builder
    {
        $today = self::today();

        return $query->enabled()
            ->whereDate($this->getTable().'.start_date', '<=', $today)
            ->whereDate($this->getTable().'.end_date', '>=', $today);
    }

    /**
     * Where the ad stands against today's date, ignoring its status: live, scheduled or expired.
     */
    protected function liveState(): Attribute
    {
        return Attribute::get(function () {
            $today = self::today();

            if ($this->start_date && $this->start_date->toDateString() > $today) {
                return self::SCHEDULED;
            }

            if ($this->end_date && $this->end_date->toDateString() < $today) {
                return self::EXPIRED;
            }

            return self::LIVE;
        });
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image ? Storage::disk('public')->url($this->image) : null);
    }

    protected function thumbUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image_thumb ? Storage::disk('public')->url($this->image_thumb) : $this->image_url);
    }
}
