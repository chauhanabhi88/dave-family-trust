<?php

namespace Modules\Gallery\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Website\Models\Concerns\HasWebsiteScopes;

class GalleryAlbum extends Model
{
    use HasWebsiteScopes, SoftDeletes;

    protected $table = 'gallery_album';

    protected $fillable = [
        'title', 'slug', 'description', 'album_date', 'meta_description', 'cover_photo_id', 'sort_order', 'status',
    ];

    protected $casts = [
        'album_date' => 'date',
        'cover_photo_id' => 'integer',
        'sort_order' => 'integer',
        'status' => 'integer',
    ];

    protected static function booted(): void
    {
        // A soft delete keeps the photos. A permanent delete must take their files with it.
        static::forceDeleting(function (GalleryAlbum $album) {
            $album->photos()->get()->each->delete();
        });
    }

    /**
     * @return HasMany<GalleryPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class, 'album_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<GalleryPhoto, $this>
     */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(GalleryPhoto::class, 'cover_photo_id');
    }

    /**
     * @return HasOne<GalleryPhoto, $this>
     */
    public function firstPhoto(): HasOne
    {
        return $this->hasOne(GalleryPhoto::class, 'album_id')->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    /**
     * The chosen cover, else the first photo, else nothing (a placeholder tile is shown).
     * Eager load `cover` and `firstPhoto` when listing albums.
     */
    public function coverPhoto(): ?GalleryPhoto
    {
        return $this->cover ?? $this->firstPhoto;
    }
}
