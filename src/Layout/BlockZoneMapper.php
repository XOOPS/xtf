<?php

declare(strict_types=1);

namespace Xtf\Layout;

/**
 * Maps XOOPS legacy block zone names to XTF slot names.
 *
 * XOOPS 2.5 defines block positions using zone names like 'canvas_left',
 * 'page_topcenter', etc. XTF consolidates these into a smaller set of
 * semantic slot names (left_sidebar, content_top, bottom_blocks, footer).
 * Unknown zones pass through unchanged for forward compatibility.
 */
final class BlockZoneMapper
{
    /** @var array<string, string> */
    private const ZONE_MAP = [
        'canvas_left'       => 'left_sidebar',
        'canvas_right'      => 'right_sidebar',
        'page_topleft'      => 'content_top',
        'page_topcenter'    => 'content_top',
        'page_topright'     => 'content_top',
        'page_bottomleft'   => 'bottom_blocks',
        'page_bottomcenter' => 'bottom_blocks',
        'page_bottomright'  => 'bottom_blocks',
        'footer_left'       => 'footer',
        'footer_center'     => 'footer',
        'footer_right'      => 'footer',
    ];

    /**
     * Map an XOOPS block zone to an XTF slot name.
     *
     * Returns the mapped slot name if the zone is known,
     * or the original zone name unchanged if unmapped.
     */
    public static function mapZone(string $xoopsZone): string
    {
        return self::ZONE_MAP[$xoopsZone] ?? $xoopsZone;
    }

    /**
     * Return the full zone-to-slot mapping array.
     *
     * @return array<string, string>
     */
    public static function allMappings(): array
    {
        return self::ZONE_MAP;
    }
}
