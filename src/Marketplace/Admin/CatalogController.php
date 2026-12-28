<?php

declare(strict_types=1);

namespace Xtf\Marketplace\Admin;

use Xtf\Marketplace\WidgetCatalog;

/**
 * Admin endpoints for browsing the widget catalog.
 *
 * Provides list (grouped by category), search, and detail inspection
 * for registered widgets. Each method returns an associative array
 * suitable for JSON encoding as an AJAX response.
 */
final class CatalogController
{
    public function __construct(
        private readonly WidgetCatalog $catalog,
    ) {
    }

    /**
     * List all widgets grouped by category.
     *
     * Each widget entry contains name, title, and description.
     *
     * @return array{success: bool, categories: array<string, list<array{name: string, title: string, description: string}>>}
     */
    public function listAll(): array
    {
        $grouped = $this->catalog->byCategory();
        $categories = [];

        foreach ($grouped as $category => $definitions) {
            $items = [];
            foreach ($definitions as $def) {
                $items[] = [
                    'name'        => $def->name,
                    'title'       => $def->title,
                    'description' => $def->description,
                ];
            }
            $categories[$category] = $items;
        }

        return [
            'success'    => true,
            'categories' => $categories,
        ];
    }

    /**
     * Search widgets by query string (case-insensitive substring match).
     *
     * @return array{success: bool, results: list<array{name: string, title: string, description: string, category: string}>}
     */
    public function search(string $query): array
    {
        $matches = $this->catalog->search($query);
        $results = [];

        foreach ($matches as $def) {
            $results[] = [
                'name'        => $def->name,
                'title'       => $def->title,
                'description' => $def->description,
                'category'    => $def->category,
            ];
        }

        return [
            'success' => true,
            'results' => $results,
        ];
    }

    /**
     * Return full detail for a single widget, or error if not found.
     *
     * @return array{success: bool, widget: array{name: string, title: string, description: string, category: string, variants: list<string>, props: list<array{name: string, type: string, default: mixed, label: string}>}|null, message?: string}
     */
    public function detail(string $widgetName): array
    {
        $detail = $this->catalog->detail($widgetName);

        if ($detail === null) {
            return [
                'success' => false,
                'widget'  => null,
                'message' => "Widget '{$widgetName}' not found.",
            ];
        }

        return [
            'success' => true,
            'widget'  => $detail,
        ];
    }
}
