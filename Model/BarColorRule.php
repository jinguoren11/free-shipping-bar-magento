<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model;

/**
 * The one rule for the progress bar color: "#rgb" or "#rrggbb". Used by the admin field check and by the storefront
 * fallback, so both always agree.
 */
class BarColorRule
{
    public const DEFAULT_COLOR = '#3b6ea5';

    /**
     * @param string $color
     * @return bool
     */
    public static function isValid(string $color): bool
    {
        return (bool) preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})\z/', $color);
    }

    /**
     * The color to use: the given one when valid, otherwise the default blue.
     *
     * @param string $color
     * @return string
     */
    public static function resolve(string $color): string
    {
        $color = trim($color);
        return self::isValid($color) ? $color : self::DEFAULT_COLOR;
    }
}
