<?php

namespace Modules\Website\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Modules\Website\Models\Concerns\HasWebsiteScopes;

class Bulletin extends Model
{
    use HasWebsiteScopes, SoftDeletes;

    protected $table = 'bulletin';

    protected $fillable = [
        'title', 'type', 'subtitle', 'file', 'file_size', 'publish_date', 'show_on_home', 'sort_order', 'status',
    ];

    protected $casts = [
        'publish_date' => 'date',
        'file_size' => 'integer',
        'type' => 'integer',
    ];

    /**
     * Enabled bulletins flagged for the home page: manual order first, then newest.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForHome(Builder $query): Builder
    {
        return $query->enabled()
            ->where('show_on_home', config('core.yes'))
            ->orderBy('sort_order')
            ->orderByDesc('publish_date')
            ->orderByDesc('id');
    }

    protected function fileUrl(): Attribute
    {
        return Attribute::get(fn () => $this->file ? Storage::disk('public')->url($this->file) : null);
    }

    protected function fileSizeHuman(): Attribute
    {
        return Attribute::get(fn () => human_filesize((int) $this->file_size));
    }

    protected function typeLabel(): Attribute
    {
        return Attribute::get(function () {
            $key = config('website.bulletin_types.'.$this->type, 'other');

            return trans('website::bulletin.types.'.$key);
        });
    }
}
