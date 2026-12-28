<?php

declare(strict_types=1);

namespace Xtf\Preferences;

use Xtf\Contracts\PreferencesProviderInterface;
use Xtf\Theme\ThemeManifest;

/**
 * High-level preferences manager with cascade resolution.
 *
 * Resolution order: provider value -> manifest preference default -> method $default.
 */
final class PreferencesManager
{
    public function __construct(
        private readonly PreferencesProviderInterface $provider,
        private readonly ?ThemeManifest $manifest = null,
    ) {
    }

    /**
     * Get a preference value with cascade resolution.
     *
     * Resolution: provider value -> manifest preference default -> $default.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        // 1. Check provider (user-set value)
        $providerValue = $this->provider->get($key);

        if ($providerValue !== null) {
            return $providerValue;
        }

        // 2. Check manifest preference default
        if ($this->manifest !== null) {
            $definitions = $this->manifest->preferenceDefinitions();

            if (isset($definitions[$key])) {
                return $definitions[$key]->default;
            }
        }

        // 3. Final fallback
        return $default;
    }

    /**
     * Store a preference value (delegates to provider).
     */
    public function set(string $key, mixed $value): void
    {
        $this->provider->set($key, $value);
    }

    /**
     * Shorthand: is dark mode enabled?
     */
    public function isDarkMode(): bool
    {
        return (bool) $this->get('dark_mode', false);
    }

    /**
     * Shorthand: active color scheme.
     */
    public function getColorScheme(): string
    {
        $scheme = $this->get('color_scheme', 'blue');

        return is_string($scheme) ? $scheme : 'blue';
    }

    /**
     * Shorthand: font size preference.
     */
    public function getFontSize(): string
    {
        $size = $this->get('font_size', 'default');

        return is_string($size) ? $size : 'default';
    }

    /**
     * Check whether a preference key is user-overridable per the manifest.
     */
    public function isUserOverridable(string $key): bool
    {
        if ($this->manifest === null) {
            return false;
        }

        $definitions = $this->manifest->preferenceDefinitions();

        if (!isset($definitions[$key])) {
            return false;
        }

        return $definitions[$key]->userOverridable;
    }

    /**
     * Return all resolved preferences.
     *
     * Merges all manifest preference keys (resolved through cascade)
     * with any additional provider-only keys.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [];

        // Start with manifest preference keys (resolved through cascade)
        if ($this->manifest !== null) {
            foreach ($this->manifest->preferenceDefinitions() as $key => $definition) {
                $result[$key] = $this->get($key);
            }
        }

        // Add provider-only keys (not in manifest)
        foreach ($this->provider->all() as $key => $value) {
            if (!isset($result[$key])) {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
