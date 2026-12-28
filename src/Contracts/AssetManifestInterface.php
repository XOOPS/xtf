<?php

declare(strict_types=1);

namespace Xtf\Contracts;

/**
 * Describes the CSS and JS assets provided by a theme.
 *
 * Merges the XADF concepts of AssetManifestInterface and
 * VersionedAssetManifestInterface — version() is always required
 * for cache busting.
 */
interface AssetManifestInterface
{
    /**
     * Return CSS file paths relative to the theme root.
     *
     * @return string[]
     */
    public function css(): array;

    /**
     * Return JS file paths relative to the theme root.
     *
     * @return string[]
     */
    public function js(): array;

    /**
     * Return the version string used for cache busting.
     *
     * Typically comes from theme.json "version" field.
     */
    public function version(): string;
}
