<?php

declare(strict_types=1);

namespace Xtf\Dashboard;

use Xtf\Logging\ErrorLogger;

/**
 * Scans module directories for dashboard widget implementations.
 *
 * Discovery follows a zero-config convention:
 *   1. Check {module}/class/ModernThemeWidget.php (preferred)
 *   2. Check {module}/class/XadfWidget.php (backward compat)
 *
 * The expected class name is Ucfirst(dirname) . 'ModernThemeWidget'
 * and must implement ModernThemeWidgetInterface.
 */
final class DashboardWidgetDiscovery
{
    /** @var list<string> */
    private const array WIDGET_FILES = [
        'ModernThemeWidget.php',
        'XadfWidget.php',
    ];

    /**
     * Discover all enabled dashboard widgets in the given modules directory.
     *
     * @return DashboardWidgetAdapter[] sorted by priority ascending
     */
    public function discover(string $modulesDir): array
    {
        if (!is_dir($modulesDir)) {
            return [];
        }

        $entries = scandir($modulesDir);
        if ($entries === false) {
            return [];
        }

        $widgets = [];

        foreach ($entries as $dirname) {
            if ($dirname === '.' || $dirname === '..') {
                continue;
            }

            $moduleDir = $modulesDir . '/' . $dirname;
            if (!is_dir($moduleDir)) {
                continue;
            }

            try {
                $adapter = $this->discoverModule($modulesDir, $dirname);
                if ($adapter !== null) {
                    $widgets[] = $adapter;
                }
            } catch (\Throwable $e) {
                // Error boundary: never break the dashboard for a single broken module
                ErrorLogger::log($e, 'DashboardWidgetDiscovery::discover(' . $dirname . ')');
                continue;
            }
        }

        usort($widgets, static fn(DashboardWidgetAdapter $a, DashboardWidgetAdapter $b): int
            => $a->getPriority() <=> $b->getPriority());

        return $widgets;
    }

    private function discoverModule(string $modulesDir, string $dirname): ?DashboardWidgetAdapter
    {
        $classDir = $modulesDir . '/' . $dirname . '/class';
        if (!is_dir($classDir)) {
            return null;
        }

        // Find the first matching widget file (ModernThemeWidget.php first, XadfWidget.php second)
        $widgetFile = null;
        foreach (self::WIDGET_FILES as $candidate) {
            $path = $classDir . '/' . $candidate;
            if (is_file($path)) {
                $widgetFile = $path;
                break;
            }
        }

        if ($widgetFile === null) {
            return null;
        }

        // Security: validate realpath is within modulesDir (prevents path traversal)
        $realPath = realpath($widgetFile);
        $realModulesDir = realpath($modulesDir);
        if (
            $realPath === false || $realModulesDir === false
            || !str_starts_with($realPath, $realModulesDir)
        ) {
            return null;
        }

        require_once $widgetFile;

        // Build expected class name: Ucfirst(dirname) . 'ModernThemeWidget'
        $className = ucfirst($dirname) . 'ModernThemeWidget';

        if (!class_exists($className, false)) {
            return null;
        }

        $ref = new \ReflectionClass($className);
        if (!$ref->implementsInterface(ModernThemeWidgetInterface::class)) {
            return null;
        }

        /** @var ModernThemeWidgetInterface $instance */
        $instance = new $className();

        if (!$instance->isWidgetEnabled()) {
            return null;
        }

        $config = $instance instanceof DashboardWidgetInterface
            ? $instance->getWidgetConfig()
            : [];

        return new DashboardWidgetAdapter($instance, $dirname, $config);
    }
}
