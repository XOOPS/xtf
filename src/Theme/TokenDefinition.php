<?php

declare(strict_types=1);

namespace Xtf\Theme;

/**
 * Typed value object for a single design token definition.
 *
 * Replaces the raw key=>value string pair from theme.json's "tokens" section
 * with a strongly-typed, immutable data holder.
 */
final readonly class TokenDefinition
{
    /**
     * @param string $key          Token key in dot-notation (e.g., "color.primary")
     * @param string $defaultValue CSS value (e.g., "#2563eb", "4px")
     */
    public function __construct(
        public string $key,
        public string $defaultValue,
    ) {
    }
}
