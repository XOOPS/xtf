<?php

declare(strict_types=1);

namespace Xtf\Dashboard;

/**
 * Extended dashboard widget interface for XMF widget pipeline integration.
 *
 * Adds optional configuration (cache TTL, visibility groups, variant)
 * on top of the base ModernThemeWidgetInterface contract.
 */
interface DashboardWidgetInterface extends ModernThemeWidgetInterface
{
    /**
     * Optional configuration for XMF widget pipeline integration.
     *
     * Supported keys:
     *   'cache_ttl'         => int (seconds, 0 = no cache)
     *   'visibility_groups' => int[] (XOOPS group IDs, empty = all)
     *   'variant'           => string (widget variant name)
     *
     * @return array<string, mixed>
     */
    public function getWidgetConfig(): array;
}
