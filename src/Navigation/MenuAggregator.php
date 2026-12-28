<?php

declare(strict_types=1);

namespace Xtf\Navigation;

use Xtf\Contracts\MenuProviderInterface;

/**
 * Merges multiple MenuProviderInterface providers into one flat menu list.
 *
 * Providers are queried in registration order. Each provider returns its
 * own hierarchical items (with nested 'children' arrays). The aggregator
 * concatenates all provider results into a single flat array.
 */
final class MenuAggregator
{
    /** @var MenuProviderInterface[] */
    private array $providers = [];

    public function addProvider(MenuProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    /**
     * Merge all provider items in registration order.
     *
     * Each item: ['title' => string, 'link' => string, 'icon' => string, 'children' => array]
     *
     * @return array<int, array<string, mixed>>
     */
    public function tree(): array
    {
        $items = [];

        foreach ($this->providers as $provider) {
            foreach ($provider->items() as $item) {
                $items[] = $item;
            }
        }

        return $items;
    }
}
