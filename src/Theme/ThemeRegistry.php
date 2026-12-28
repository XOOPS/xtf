<?php

declare(strict_types=1);

namespace Xtf\Theme;

use Xtf\Contracts\ThemeInterface;

/**
 * Static singleton holding the active theme for the current request.
 *
 * ThemeRegistry provides global access to the currently active theme.
 * It is set once during the XOOPS boot sequence and remains immutable
 * for the duration of the request.
 */
final class ThemeRegistry
{
    private static ?ThemeInterface $active = null;

    /**
     * Set the active theme for this request.
     */
    public static function setActive(ThemeInterface $theme): void
    {
        self::$active = $theme;
    }

    /**
     * Get the currently active theme, or null if none is set.
     */
    public static function active(): ?ThemeInterface
    {
        return self::$active;
    }

    /**
     * Clear the active theme (primarily for testing).
     */
    public static function reset(): void
    {
        self::$active = null;
    }
}
