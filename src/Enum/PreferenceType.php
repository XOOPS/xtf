<?php

declare(strict_types=1);

namespace Xtf\Enum;

/**
 * Backed enum for the type field of a theme preference definition.
 *
 * Maps the constrained string domain ("bool", "boolean", "select", "text",
 * "string", "dropdown", "textarea") to a small set of canonical cases.
 */
enum PreferenceType: string
{
    case Bool = 'bool';
    case Select = 'select';
    case Text = 'text';
    case String = 'string';

    /**
     * Resolve a raw type string (including legacy aliases) to a canonical case.
     *
     * Unknown types default to String.
     */
    public static function fromAlias(string $type): self
    {
        return match (strtolower($type)) {
            'boolean', 'bool' => self::Bool,
            'select', 'dropdown' => self::Select,
            'text', 'textarea' => self::Text,
            default => self::String,
        };
    }
}
