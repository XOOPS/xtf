<?php

declare(strict_types=1);

namespace Xtf\Theme;

use Xtf\Enum\PreferenceType;

/**
 * Typed value object for a single theme preference definition.
 *
 * Replaces the raw array from theme.json's "preferences" section with a
 * strongly-typed, immutable data holder. Schema validation happens once
 * at construction — consumers never need to cast or validate ad-hoc.
 */
final readonly class PreferenceDefinition
{
    /**
     * @param string         $key             Preference key (e.g., "dark_mode")
     * @param mixed          $default         Default value for this preference
     * @param bool           $userOverridable Whether end-users can override this preference
     * @param PreferenceType $type            Field type enum
     * @param string         $label           Human-readable label (derived from key if empty)
     * @param list<string>   $choices         Valid choices for "select" type preferences
     */
    public function __construct(
        public string $key,
        public mixed $default,
        public bool $userOverridable = false,
        public PreferenceType $type = PreferenceType::String,
        public string $label = '',
        public array $choices = [],
    ) {
    }

    /**
     * Create a PreferenceDefinition from a raw theme.json array entry.
     *
     * Normalizes the type field (handles aliases like "bool" -> "boolean"),
     * infers type from default value when not specified, and derives a
     * human-readable label from the key when not provided.
     *
     * @param string               $key  Preference key
     * @param array<string, mixed> $data Raw array from theme.json preference entry
     */
    public static function fromArray(string $key, array $data): self
    {
        $default = $data['default'] ?? null;
        $userOverridable = (bool) ($data['user_overridable'] ?? false);
        $label = isset($data['label']) && is_string($data['label'])
            ? $data['label']
            : ucwords(str_replace('_', ' ', $key));

        $type = self::resolveType($data, $default);
        $choices = self::resolveChoices($data);

        return new self(
            key: $key,
            default: $default,
            userOverridable: $userOverridable,
            type: $type,
            label: $label,
            choices: $choices,
        );
    }

    /**
     * Resolve the field type from explicit "type" key or infer from default value.
     *
     * @param array<string, mixed> $data
     */
    private static function resolveType(array $data, mixed $default): PreferenceType
    {
        if (isset($data['type']) && is_string($data['type'])) {
            return PreferenceType::fromAlias($data['type']);
        }

        // Infer from default value type
        if (is_bool($default)) {
            return PreferenceType::Bool;
        }

        if (isset($data['choices']) && is_array($data['choices'])) {
            return PreferenceType::Select;
        }

        // Legacy: "options" key also triggers select
        if (isset($data['options']) && is_array($data['options'])) {
            return PreferenceType::Select;
        }

        return PreferenceType::Text;
    }

    /**
     * Extract choices from "choices" or legacy "options" key.
     *
     * @param array<string, mixed> $data
     *
     * @return list<string>
     */
    private static function resolveChoices(array $data): array
    {
        if (isset($data['choices']) && is_array($data['choices'])) {
            /** @var list<string> */
            return $data['choices'];
        }

        if (isset($data['options']) && is_array($data['options'])) {
            /** @var list<string> */
            return $data['options'];
        }

        return [];
    }
}
