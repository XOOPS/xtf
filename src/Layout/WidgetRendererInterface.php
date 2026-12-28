<?php

declare(strict_types=1);

namespace Xtf\Layout;

/**
 * Adapter interface for XMF's WidgetRenderer.
 *
 * XTF depends on XMF at runtime but should not create a compile-time
 * dependency on the concrete WidgetRenderer class in its own source.
 * This interface captures the exact render() contract SlotRenderer needs.
 */
interface WidgetRendererInterface
{
    /**
     * Render a widget to HTML.
     *
     * @param array<string, mixed> $props
     * @return object{html: string} Result object with an html property
     */
    public function render(
        string $name,
        array $props = [],
        ?string $variant = null,
        bool $eager = false,
    ): object;
}
