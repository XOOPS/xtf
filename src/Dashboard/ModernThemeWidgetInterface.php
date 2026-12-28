<?php

declare(strict_types=1);

namespace Xtf\Dashboard;

/**
 * Dashboard widget contract from the Modern admin theme.
 *
 * Module developers implement this interface to provide dashboard
 * widgets that the theme can discover and render.
 */
interface ModernThemeWidgetInterface
{
    /**
     * Return widget data for dashboard display.
     *
     * Required keys: 'title' (string), 'icon' (escaped string or IconReference)
     * Recommended: 'stats' (array<string, int|string>), 'admin_url' (string)
     * Optional: 'recent' (array of items with 'title', 'date', 'author', 'status', 'status_class')
     *
     * Return empty array to hide the widget.
     *
     * @return array<string, mixed>
     */
    public function getWidgetData(): array;

    /**
     * Widget display priority. Lower numbers render first.
     *
     * Recommended ranges: 10-30 for core modules, 40-60 for standard, 70-90 for optional.
     */
    public function getWidgetPriority(): int;

    /**
     * Whether this widget should be displayed.
     *
     * Use for permission checks, data availability checks, etc.
     */
    public function isWidgetEnabled(): bool;
}
