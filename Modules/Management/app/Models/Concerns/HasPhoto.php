<?php

namespace Modules\Management\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * `photo` and `photo_thumb` on the public disk. Files are removed only after the database
 * change has happened: when a photo is replaced or cleared, and when a row is deleted for good
 * (a soft-deleted row keeps its photo).
 */
trait HasPhoto
{
    protected static function bootHasPhoto(): void
    {
        static::updated(function ($model) {
            if ($model->wasChanged('photo')) {
                self::deletePhotoFiles($model->getRawOriginal('photo'), $model->getRawOriginal('photo_thumb'));
            }
        });

        if (! in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::deleted(fn ($model) => self::deletePhotoFiles($model->photo, $model->photo_thumb));
        }
    }

    protected static function deletePhotoFiles(?string ...$paths): void
    {
        Storage::disk('public')->delete(array_values(array_filter($paths)));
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
