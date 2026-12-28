<?php

declare(strict_types=1);

namespace Xtf\Bridge;

use Xtf\Contracts\AssetManifestInterface;
use Xtf\Contracts\FrontendThemeInterface;
use Xtf\Contracts\LayoutInterface;

/**
 * Wraps XOOPS legacy xos_opal_Theme as an XTF FrontendThemeInterface.
 *
 * Reads theme.json from the theme directory if it exists, providing
 * typed access to theme metadata, assets, layout, and options.
 * Falls back to sensible defaults when no theme.json is present
 * (legacy themes without XTF configuration).
 */
final class FrontEndThemeAdapter implements FrontendThemeInterface
{
    /** @var array<string, mixed>|null */
    private readonly ?array $themeJsonData;

    /**
     * @param \xos_opal_Theme          $opalTheme    The legacy xos_opal_Theme instance
     * @param array<string, mixed>|null $themeJsonData Parsed theme.json content or null
     */
    private function __construct(
        private readonly \xos_opal_Theme $opalTheme,
        ?array $themeJsonData,
    ) {
        $this->themeJsonData = $themeJsonData;
    }

    /**
     * Factory. Reads theme.json from theme directory if it exists.
     */
    public static function wrap(\xos_opal_Theme $opalTheme): self
    {
        $themeJsonData = null;

        $path = $opalTheme->path;

        if ($path !== '') {
            $jsonFile = rtrim($path, '/\\') . '/theme.json';

            if (file_exists($jsonFile)) {
                $json = file_get_contents($jsonFile);

                if ($json !== false) {
                    try {
                        /** @var array<string, mixed> $decoded */
                        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
                        $themeJsonData = $decoded;
                    } catch (\JsonException) {
                        // Invalid JSON — fall through to null
                    }
                }
            }
        }

        return new self($opalTheme, $themeJsonData);
    }

    /**
     * Returns theme dirname from the opalTheme.
     */
    public function id(): string
    {
        return $this->opalTheme->folderName;
    }

    /**
     * Returns from theme.json['name'] or theme dirname.
     */
    public function name(): string
    {
        if ($this->themeJsonData !== null) {
            $name = $this->themeJsonData['name'] ?? '';

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return $this->id();
    }

    /**
     * Returns from theme.json['version'] or '0.0.0'.
     */
    public function version(): string
    {
        if ($this->themeJsonData !== null) {
            $version = $this->themeJsonData['version'] ?? '';

            if (is_string($version) && $version !== '') {
                return $version;
            }
        }

        return '0.0.0';
    }

    /**
     * Returns FrontEndAssetManifest with CSS/JS from theme.json.
     */
    public function assets(): AssetManifestInterface
    {
        if ($this->themeJsonData !== null) {
            $assets = $this->themeJsonData['assets'] ?? [];

            if (is_array($assets)) {
                /** @var list<string> $css */
                $css = $assets['css'] ?? [];

                /** @var list<string> $js */
                $js = $assets['js'] ?? [];

                return new FrontEndAssetManifest(
                    css: $css,
                    js: $js,
                    version: $this->version(),
                );
            }
        }

        return new FrontEndAssetManifest(version: $this->version());
    }

    /**
     * Returns FrontEndSlotLayout if theme.json has slots, else basic layout.
     */
    public function layout(): LayoutInterface
    {
        if ($this->themeJsonData !== null) {
            $slots = $this->themeJsonData['slots'] ?? [];

            if (is_array($slots) && $slots !== []) {
                return FrontEndSlotLayout::fromThemeJson($this->themeJsonData);
            }
        }

        return new FrontEndSlotLayout();
    }

    /**
     * Returns from theme.json['options'] or [].
     *
     * @return array<string, mixed>
     */
    public function options(): array
    {
        if ($this->themeJsonData !== null) {
            $options = $this->themeJsonData['options'] ?? [];

            if (is_array($options)) {
                /** @var array<string, mixed> $options */
                return $options;
            }
        }

        return [];
    }

    /**
     * Returns the original opalTheme object.
     */
    public function unwrap(): \xos_opal_Theme
    {
        return $this->opalTheme;
    }
}
