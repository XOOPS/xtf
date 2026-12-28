<?php

declare(strict_types=1);

namespace Xtf\Bridge;

use Xtf\Contracts\AssetManifestInterface;

/**
 * Extracts CSS/JS from theme.json or legacy theme properties.
 *
 * Used by FrontEndThemeAdapter to provide asset manifest data
 * from the parsed theme.json or from default empty state when
 * no theme.json exists.
 */
final readonly class FrontEndAssetManifest implements AssetManifestInterface
{
    /**
     * @param list<string> $css     CSS file paths relative to theme root
     * @param list<string> $js      JS file paths relative to theme root
     * @param string       $version Version string for cache busting
     */
    public function __construct(
        private array $css = [],
        private array $js = [],
        private string $version = '0.0.0',
    ) {
    }

    /**
     * @return list<string>
     */
    public function css(): array
    {
        return $this->css;
    }

    /**
     * @return list<string>
     */
    public function js(): array
    {
        return $this->js;
    }

    public function version(): string
    {
        return $this->version;
    }
}
