<?php

namespace Modules\Website\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Modules\Website\Models\Concerns\HasWebsiteScopes;

class StudentAchievement extends Model
{
    use HasWebsiteScopes, SoftDeletes;

    protected $table = 'student_achievement';

    protected $fillable = [
        'student_name', 'photo', 'photo_thumb', 'category', 'achievement', 'award', 'event_name', 'class_or_course',
        'institution', 'parent_name', 'customer_id', 'city', 'achievement_date', 'description', 'guardian_consent',
        'consent_recorded_by', 'consent_recorded_at', 'show_on_home', 'sort_order', 'status',
    ];

    protected $casts = [
        'achievement_date' => 'date',
        'consent_recorded_at' => 'datetime',
        'category' => 'integer',
    ];

    /**
     * Most students are minors, so a record is never published without a recorded guardian consent.
     */
    protected static function booted(): void
    {
        static::saving(function (self $achievement) {
            if ((int) $achievement->guardian_consent !== (int) config('core.yes')) {
                $achievement->status = config('core.disabled');
            }
        });
    }

    /**
     * Enabled entries with the guardian's consent: the only ones the public site may show.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->enabled()->where($this->getTable().'.guardian_consent', config('core.yes'));
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForHome(Builder $query): Builder
    {
        return $query->published()
            ->where($this->getTable().'.show_on_home', config('core.yes'))
            ->orderBy($this->getTable().'.sort_order')
            ->orderByDesc($this->getTable().'.achievement_date')
            ->orderByDesc($this->getTable().'.id');
    }

    protected function categoryLabel(): Attribute
    {
        return Attribute::get(function () {
            $key = config('website.achievement_categories.'.$this->category, 'other');

            return trans('website::student_corner.categories.'.$key);
        });
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo ? Storage::disk('public')->url($this->photo) : null);
    }

    protected function thumbUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo_thumb ? Storage::disk('public')->url($this->photo_thumb) : $this->photo_url);
    }
}
