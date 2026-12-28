<?php

declare(strict_types=1);

namespace Xtf\Asset;

use Xtf\Contracts\AssetManifestInterface;

/**
 * Renders CSS <link> and JS <script> tags with version-based cache busting.
 *
 * All URL attributes are escaped via htmlspecialchars() to prevent XSS.
 * Absolute URLs (http://, https://, //) are left as-is; relative URLs
 * are prefixed with the given basePath.
 */
final class AssetManager
{
    /**
     * Render <link rel="stylesheet"> tags for each CSS file in the manifest.
     */
    public function renderCssTags(AssetManifestInterface $assets, string $basePath = ''): string
    {
        $files = $assets->css();

        if ($files === []) {
            return '';
        }

        $version = $assets->version();
        $tags = [];

        foreach ($files as $file) {
            $url = $this->buildUrl($file, $basePath, $version);
            $escaped = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $tags[] = sprintf('<link rel="stylesheet" href="%s">', $escaped);
        }

        return implode("\n", $tags);
    }

    /**
     * Render <script> tags for each JS file in the manifest.
     */
    public function renderJsTags(AssetManifestInterface $assets, string $basePath = ''): string
    {
        $files = $assets->js();

        if ($files === []) {
            return '';
        }

        $version = $assets->version();
        $tags = [];

        foreach ($files as $file) {
            $url = $this->buildUrl($file, $basePath, $version);
            $escaped = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $tags[] = sprintf('<script src="%s"></script>', $escaped);
        }

        return implode("\n", $tags);
    }

    /**
     * Render all tags: CSS first, then JS.
     */
    public function renderAllTags(AssetManifestInterface $assets, string $basePath = ''): string
    {
        $css = $this->renderCssTags($assets, $basePath);
        $js = $this->renderJsTags($assets, $basePath);

        if ($css === '' && $js === '') {
            return '';
        }

        if ($css === '') {
            return $js;
        }

        if ($js === '') {
            return $css;
        }

        return $css . "\n" . $js;
    }

    /**
     * Build a full URL with optional basePath prefix and version query param.
     *
     * Absolute URLs (http://, https://, //) are not prefixed.
     */
    private function buildUrl(string $file, string $basePath, string $version): string
    {
        if ($this->isAbsoluteUrl($file) || $basePath === '') {
            $url = $file;
        } else {
            $url = rtrim($basePath, '/') . '/' . $file;
        }

        if ($version !== '') {
            $url .= '?v=' . $version;
        }

        return $url;
    }

    /**
     * Check whether a URL is absolute (starts with http://, https://, or //).
     */
    private function isAbsoluteUrl(string $url): bool
    {
        return str_starts_with($url, 'https://')
            || str_starts_with($url, 'http://')
            || str_starts_with($url, '//');
    }
}
