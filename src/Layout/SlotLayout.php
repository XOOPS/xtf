<?php

declare(strict_types=1);

namespace Xtf\Layout;

use Xtf\Contracts\SlotLayoutInterface;
use Xtf\Theme\ThemeManifest;

/**
 * Immutable slot-based layout constructed from array data (typically from ThemeManifest).
 *
 * Holds slot names, template mappings, group definitions, and render order
 * for full page composition by SlotRenderer.
 */
final readonly class SlotLayout implements SlotLayoutInterface
{
    /**
     * @param list<string>                                                       $slots         Slot names
     * @param array<string, string>                                              $slotTemplates Slot-to-template mapping
     * @param array<string, array{slots: list<string>, wrapper?: string, class?: string}> $slotGroups    Group definitions
     * @param list<string>                                                       $renderOrder   Ordered layout items
     */
    public function __construct(
        private array $slots,
        private array $slotTemplates,
        private array $slotGroups,
        private array $renderOrder,
    ) {
    }

    /**
     * Create a SlotLayout from a ThemeManifest.
     */
    public static function fromManifest(ThemeManifest $manifest): self
    {
        // Convert SlotGroupDefinition DTOs back to raw arrays for SlotLayout's
        // internal representation (consumed by SlotRenderer via slotGroups())
        $groups = [];

        foreach ($manifest->slotGroupDefinitions() as $name => $definition) {
            $groups[$name] = [
                'slots' => $definition->slots,
                'wrapper' => $definition->wrapper,
                'class' => $definition->class,
            ];
        }

        return new self(
            slots: $manifest->slots(),
            slotTemplates: $manifest->slotTemplates(),
            slotGroups: $groups,
            renderOrder: $manifest->renderOrder(),
        );
    }

    /**
     * @return list<string>
     */
    public function slots(): array
    {
        return $this->slots;
    }

    /**
     * @return array<string, string>
     */
    public function slotTemplates(): array
    {
        return $this->slotTemplates;
    }

    /**
     * @return array<string, array{slots: list<string>, wrapper?: string, class?: string}>
     */
    public function slotGroups(): array
    {
        return $this->slotGroups;
    }

    /**
     * @return list<string>
     */
    public function renderOrder(): array
    {
        return $this->renderOrder;
    }
}
