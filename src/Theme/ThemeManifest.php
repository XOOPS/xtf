<?php

declare(strict_types=1);

namespace Xtf\Theme;

/**
 * Parses a theme.json file and exposes typed getters for all fields.
 *
 * ThemeManifest is a read-only data holder. It does not perform inheritance
 * resolution — that responsibility belongs to ThemeResolver.
 *
 * Provides both raw array accessors (backward compat) and typed DTO accessors
 * (preferenceDefinitions, tokenDefinitions, slotGroupDefinitions).
 */
final class ThemeManifest
{
    /** @var array<string, PreferenceDefinition>|null */
    private ?array $cachedPreferenceDefinitions = null;

    /** @var array<string, TokenDefinition>|null */
    private ?array $cachedTokenDefinitions = null;

    /** @var array<string, SlotGroupDefinition>|null */
    private ?array $cachedSlotGroupDefinitions = null;

    /**
     * @param array<string, mixed> $data Parsed theme.json content
     * @param string               $path Absolute path to the theme directory
     */
    private function __construct(
        private readonly array $data,
        private readonly string $path,
    ) {
    }

    /**
     * Load and parse a theme.json file from the given theme directory.
     *
     * @param string $themePath Absolute path to the theme directory (containing theme.json)
     *
     * @throws \RuntimeException If theme.json is missing or contains invalid JSON
     */
    public static function load(string $themePath): self
    {
        $file = rtrim($themePath, '/\\') . '/theme.json';

        if (!file_exists($file)) {
            throw new \RuntimeException(
                sprintf('Theme manifest not found: %s', $file)
            );
        }

        $json = file_get_contents($file);

        if ($json === false) {
            throw new \RuntimeException(
                sprintf('Unable to read theme manifest: %s', $file)
            );
        }

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException(
                sprintf('Invalid JSON in theme manifest %s: %s', $file, $e->getMessage()),
                0,
                $e,
            );
        }

        /** @var array<string, mixed> $data */
        return new self($data, rtrim($themePath, '/\\'));
    }

    /**
     * Stable theme identifier derived from the directory name.
     *
     * Use this — not name() — for DB keys, cache keys, and any persistent identity.
     * The directory name never changes even if the human-readable name is updated.
     */
    public function id(): string
    {
        return basename($this->path);
    }

    /**
     * Theme display name.
     */
    public function name(): string
    {
        $name = $this->data['name'] ?? '';

        return is_string($name) ? $name : '';
    }

    /**
     * Theme version string (semver).
     */
    public function version(): string
    {
        $version = $this->data['version'] ?? '';

        return is_string($version) ? $version : '';
    }

    /**
     * Parent theme directory name for inheritance, or empty string if none.
     *
     * The trailing underscore avoids collision with the PHP keyword `extends`.
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- avoids PHP keyword collision
    public function extends_(): string
    {
        $extends = $this->data['extends'] ?? '';

        return is_string($extends) ? $extends : '';
    }

    /**
     * CSS asset paths declared by this theme.
     *
     * @return list<string>
     */
    public function css(): array
    {
        $assets = $this->data['assets'] ?? [];

        if (!is_array($assets)) {
            return [];
        }

        /** @var list<string> */
        return $assets['css'] ?? [];
    }

    /**
     * JS asset paths declared by this theme.
     *
     * @return list<string>
     */
    public function js(): array
    {
        $assets = $this->data['assets'] ?? [];

        if (!is_array($assets)) {
            return [];
        }

        /** @var list<string> */
        return $assets['js'] ?? [];
    }

    /**
     * Slot names declared by this theme.
     *
     * @return list<string>
     */
    public function slots(): array
    {
        /** @var list<string> */
        return $this->data['slots'] ?? [];
    }

    /**
     * Mapping of slot name to template path.
     *
     * @return array<string, string>
     */
    public function slotTemplates(): array
    {
        /** @var array<string, string> */
        return $this->data['slot_templates'] ?? [];
    }

    /**
     * Slot group definitions (name => {slots, wrapper, class}).
     *
     * @return array<string, array{slots: list<string>, wrapper: string, class: string}>
     */
    public function slotGroups(): array
    {
        /** @var array<string, array{slots: list<string>, wrapper: string, class: string}> */
        return $this->data['slot_groups'] ?? [];
    }

    /**
     * Top-level render order — slot names and @group references.
     *
     * @return list<string>
     */
    public function renderOrder(): array
    {
        /** @var list<string> */
        return $this->data['render_order'] ?? [];
    }

    /**
     * Theme options (arbitrary key-value pairs).
     *
     * @return array<string, mixed>
     */
    public function options(): array
    {
        /** @var array<string, mixed> */
        return $this->data['options'] ?? [];
    }

    /**
     * Theme preferences with defaults and user-override flags.
     *
     * @return array<string, array{default: mixed, user_overridable: bool}>
     */
    public function preferences(): array
    {
        /** @var array<string, array{default: mixed, user_overridable: bool}> */
        return $this->data['preferences'] ?? [];
    }

    /**
     * Design tokens (dot-notation key => CSS value).
     *
     * @return array<string, string>
     */
    public function tokens(): array
    {
        /** @var array<string, string> */
        return $this->data['tokens'] ?? [];
    }

    /**
     * Absolute path to the theme directory.
     */
    public function path(): string
    {
        return $this->path;
    }

    /**
     * Full raw config array as parsed from theme.json.
     *
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        return $this->data;
    }

    // ------------------------------------------------------------------
    // Typed DTO accessors — validated once, cached for repeated access
    // ------------------------------------------------------------------

    /**
     * Preferences as typed PreferenceDefinition objects.
     *
     * Parses the raw preferences() array into PreferenceDefinition DTOs.
     * Results are cached after first call.
     *
     * @return array<string, PreferenceDefinition>
     */
    public function preferenceDefinitions(): array
    {
        if ($this->cachedPreferenceDefinitions !== null) {
            return $this->cachedPreferenceDefinitions;
        }

        $raw = $this->preferences();
        $definitions = [];

        foreach ($raw as $key => $data) {
            if (is_array($data)) {
                $definitions[$key] = PreferenceDefinition::fromArray($key, $data);
            }
        }

        $this->cachedPreferenceDefinitions = $definitions;

        return $definitions;
    }

    /**
     * Design tokens as typed TokenDefinition objects.
     *
     * Parses the raw tokens() array into TokenDefinition DTOs.
     * Results are cached after first call.
     *
     * @return array<string, TokenDefinition>
     */
    public function tokenDefinitions(): array
    {
        if ($this->cachedTokenDefinitions !== null) {
            return $this->cachedTokenDefinitions;
        }

        $raw = $this->tokens();
        $definitions = [];

        foreach ($raw as $key => $value) {
            $definitions[$key] = new TokenDefinition(
                key: $key,
                defaultValue: is_string($value) ? $value : (string) $value,
            );
        }

        $this->cachedTokenDefinitions = $definitions;

        return $definitions;
    }

    /**
     * Slot groups as typed SlotGroupDefinition objects.
     *
     * Parses the raw slotGroups() array into SlotGroupDefinition DTOs.
     * Results are cached after first call.
     *
     * @return array<string, SlotGroupDefinition>
     */
    public function slotGroupDefinitions(): array
    {
        if ($this->cachedSlotGroupDefinitions !== null) {
            return $this->cachedSlotGroupDefinitions;
        }

        $raw = $this->slotGroups();
        $definitions = [];

        foreach ($raw as $name => $data) {
            if (is_array($data)) {
                $definitions[$name] = SlotGroupDefinition::fromArray($name, $data);
            }
        }

        $this->cachedSlotGroupDefinitions = $definitions;

        return $definitions;
    }
}
