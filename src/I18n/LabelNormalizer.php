<?php

declare(strict_types=1);

namespace Xtf\I18n;

/**
 * Converts raw internal strings to display-friendly labels.
 *
 * Transforms snake_case identifiers into Title Case labels while
 * preserving XOOPS language constants (strings starting with '_')
 * unchanged.
 */
final class LabelNormalizer
{
    /**
     * Normalize a raw string into a display-friendly label.
     *
     * - Language constants (starting with '_') are returned unchanged
     * - Underscores are replaced with spaces
     * - Words are title-cased via ucwords()
     * - Leading/trailing whitespace is trimmed
     *
     * @param string $label Raw label string
     *
     * @return string Normalized display label
     */
    public function normalize(string $label): string
    {
        $label = trim($label);

        if ($label === '') {
            return '';
        }

        // Language constants start with underscore — return unchanged
        if (str_starts_with($label, '_')) {
            return $label;
        }

        // Replace underscores with spaces, then title-case
        $label = str_replace('_', ' ', $label);

        return ucwords($label);
    }
}
