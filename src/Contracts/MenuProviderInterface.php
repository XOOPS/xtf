<?php

declare(strict_types=1);

namespace Xtf\Contracts;

/**
 * Provides hierarchical menu items for theme rendering.
 */
interface MenuProviderInterface
{
    /**
     * Return hierarchical menu items.
     *
     * Each item is an associative array with at least 'title' and 'url' keys.
     * Nested children are in a 'children' key.
     *
     * @return array<int, array<string, mixed>>
     */
    public function items(): array;
}
