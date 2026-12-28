<?php

declare(strict_types=1);

namespace Xtf\Asset;

use Xtf\Theme\ThemeManifest;

/**
 * Manages CSS custom properties from theme.json's "tokens" section.
 *
 * Converts dot-notation keys (e.g., "color.primary") into CSS custom
 * properties with the --xtf- prefix (e.g., "--xtf-color-primary").
 * Supports overrides that take precedence over manifest defaults.
 */
final class DesignTokenRegistry
{
    /** @var array<string, string> */
    private array $defaults;

    /** @var array<string, string> */
    private array $overrides = [];

    /**
     * @param array<string, string> $defaults
     */
    private function __construct(array $defaults)
    {
        $this->defaults = $defaults;
    }

    /**
     * Create a registry pre-loaded with the manifest's design tokens.
     */
    public static function fromManifest(ThemeManifest $manifest): self
    {
        $defaults = [];

        foreach ($manifest->tokenDefinitions() as $key => $definition) {
            $defaults[$key] = $definition->defaultValue;
        }

        return new self($defaults);
    }

    /**
     * Set a custom override that takes precedence over the default value.
     */
    public function override(string $key, string $value): void
    {
        $this->overrides[$key] = $value;
    }

    /**
     * Get a token value: override wins, then default, then null.
     */
    public function get(string $key): ?string
    {
        return $this->overrides[$key] ?? $this->defaults[$key] ?? null;
    }

    /**
     * Return all tokens merged: defaults + overrides (overrides win).
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        return array_merge($this->defaults, $this->overrides);
    }

    /**
     * Generate CSS custom property declarations.
     *
     * Converts dot-notation keys to hyphenated names with --xtf- prefix:
     *   "color.primary" -> "--xtf-color-primary: #2563eb;"
     *   "radius.sm"     -> "--xtf-radius-sm: 4px;"
     */
    public function toCssString(): string
    {
        $tokens = $this->all();

        if ($tokens === []) {
            return '';
        }

        $lines = [];

        foreach ($tokens as $key => $value) {
            $property = '--xtf-' . str_replace('.', '-', $key);
            $lines[] = sprintf('%s: %s;', $property, $value);
        }

        return implode("\n", $lines);
    }

    /**
     * Wrap the CSS custom properties in a <style>:root { ... }</style> tag.
     *
     * Returns empty string if there are no tokens.
     */
    public function toStyleTag(): string
    {
        $css = $this->toCssString();

        if ($css === '') {
            return '';
        }

        return '<style>:root { ' . $css . ' }</style>';
    }
}
