<?php

declare(strict_types=1);

namespace Xtf\Contracts;

/**
 * General theme interface for both admin and front-end themes.
 *
 * AdminThemeInterface and FrontendThemeInterface extend this
 * with type-specific semantics.
 */
interface ThemeInterface
{
    /** Unique theme identifier (folder name). */
    public function id(): string;

    /** Human-readable theme name. */
    public function name(): string;

    /** Semver version string (e.g. "1.0.0"). */
    public function version(): string;

    /** Asset manifest for CSS/JS resources. */
    public function assets(): AssetManifestInterface;

    /** Layout descriptor with slot definitions. */
    public function layout(): LayoutInterface;

    /**
     * Theme configuration options.
     *
     * @return array<string, mixed>
     */
    public function options(): array;
}
