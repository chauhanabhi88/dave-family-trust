<?php

namespace Modules\Banner\Support;

use Modules\Banner\Models\BannerGroup;

/**
 * Rules that apply only to banners of the `home-slider` group; every other group keeps the
 * module's original validation and image handling.
 */
class HomeSlider
{
    public const GROUP_CODE = 'home-slider';

    public const MAX_KB = 5120;

    /**
     * @var array{max_width: int, max_height: int, fit: string, quality: int, thumb: array{w: int, h: int, fit: string}}
     */
    public const IMAGE_OPTIONS = [
        'max_width' => 1920,
        'max_height' => 900,
        'fit' => 'cover',
        'quality' => 80,
        'thumb' => ['w' => 600, 'h' => 282, 'fit' => 'cover'],
    ];

    public static function isGroup(mixed $groupId): bool
    {
        if (! is_numeric($groupId)) {
            return false;
        }

        return BannerGroup::whereKey((int) $groupId)->value('code') === self::GROUP_CODE;
    }
}
