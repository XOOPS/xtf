<?php

declare(strict_types=1);

namespace Xtf\Contracts;

/**
 * Extended layout with template mapping, grouping, and render ordering.
 *
 * While LayoutInterface::slots() returns just slot names,
 * this interface adds template mapping, container grouping,
 * and render ordering for full page composition.
 */
interface SlotLayoutInterface extends LayoutInterface
{
    /**
     * Return slot-to-template mapping.
     *
     * Keys are slot names, values are template paths relative to the theme.
     *
     * @return array<string, string> e.g. ['header' => 'slots/header.tpl', ...]
     */
    public function slotTemplates(): array;

    /**
     * Return slot groups for layout structure.
     *
     * Each group wraps multiple slots in a container element.
     *
     * @return array<string, array{slots: string[], wrapper?: string, class?: string}>
     */
    public function slotGroups(): array;

    /**
     * Return ordered list of top-level layout items.
     *
     * Each item is either a slot name or a group reference (prefixed with @).
     *
     * @return string[] e.g. ['header', '@main', 'footer']
     */
    public function renderOrder(): array;
}
