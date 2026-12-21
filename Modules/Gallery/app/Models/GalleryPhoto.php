<?php

namespace Modules\Gallery\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Modules\Gallery\Database\Factories\GalleryPhotoFactory;

class GalleryPhoto extends Model
{
    use HasFactory;

    public const DISK = 'public';

    protected $table = 'gallery_photo';

    protected $fillable = [
        'album_id', 'image', 'thumbnail', 'width', 'height', 'file_size', 'caption', 'sort_order',
    ];

    protected $casts = [
        'album_id' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'file_size' => 'integer',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::deleted(function (GalleryPhoto $photo) {
            Storage::disk(self::DISK)->delete([$photo->image, $photo->thumbnail]);
        });
    }

    /**
     * @return BelongsTo<GalleryAlbum, $this>
     */
    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'album_id');
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn () => Storage::disk(self::DISK)->url($this->image));
    }

    protected function thumbUrl(): Attribute
    {
        return Attribute::get(fn () => Storage::disk(self::DISK)->url($this->thumbnail));
    }

    protected static function newFactory(): GalleryPhotoFactory
    {
        return GalleryPhotoFactory::new();
    }
}
