<?php

declare(strict_types=1);

namespace Xtf\Contracts;

/**
 * Describes the slot-based layout structure of a theme.
 */
interface LayoutInterface
{
    /**
     * Return the slot names available in this layout.
     *
     * @return string[] e.g. ['header', 'sidebar', 'content', 'footer']
     */
    public function slots(): array;
}
