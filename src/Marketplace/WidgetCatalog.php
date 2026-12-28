<?php

declare(strict_types=1);

namespace Xtf\Marketplace;

use Xmf\Presentation\Widget\PropDefinition;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetRegistry;

/**
 * Reads from XMF's WidgetRegistry to present available widgets
 * grouped by category, with search and detail inspection.
 */
final class WidgetCatalog
{
    public function __construct(
        private readonly WidgetRegistry $registry,
    ) {
    }

    /**
     * Return all registered widget definitions keyed by name.
     *
     * @return array<string, WidgetDefinition>
     */
    public function all(): array
    {
        return $this->registry->all();
    }

    /**
     * Return widget definitions grouped by category.
     *
     * @return array<string, list<WidgetDefinition>>
     */
    public function byCategory(): array
    {
        return $this->registry->byCategory();
    }

    /**
     * Case-insensitive substring search across name, title, description, and category.
     *
     * @return list<WidgetDefinition>
     */
    public function search(string $query): array
    {
        $needle = mb_strtolower($query);
        $results = [];

        foreach ($this->registry->all() as $def) {
            if (
                str_contains(mb_strtolower($def->name), $needle)
                || str_contains(mb_strtolower($def->title), $needle)
                || str_contains(mb_strtolower($def->description), $needle)
                || str_contains(mb_strtolower($def->category), $needle)
            ) {
                $results[] = $def;
            }
        }

        return $results;
    }

    /**
     * Return structured detail for a single widget, or null if not found.
     *
     * @return array{name: string, title: string, description: string, category: string, variants: list<string>, props: list<array{name: string, type: string, default: mixed, label: string}>}|null
     */
    public function detail(string $name): ?array
    {
        $def = $this->registry->definition($name);
        if ($def === null) {
            return null;
        }

        $variantNames = array_map(
            static fn(object $v): string => $v->name,
            $def->variants,
        );

        $props = [];
        foreach ($def->propSchema()->definitions() as $propDef) {
            /** @var PropDefinition $propDef */
            $props[] = [
                'name'    => $propDef->name,
                'type'    => $propDef->type,
                'default' => $propDef->default,
                'label'   => $propDef->label,
            ];
        }

        return [
            'name'        => $def->name,
            'title'       => $def->title,
            'description' => $def->description,
            'category'    => $def->category,
            'variants'    => array_values($variantNames),
            'props'       => $props,
        ];
    }
}
