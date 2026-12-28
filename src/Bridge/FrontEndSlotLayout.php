<?php

declare(strict_types=1);

namespace Xtf\Bridge;

use Xtf\Contracts\SlotLayoutInterface;

/**
 * Implements SlotLayoutInterface from theme.json data.
 *
 * Provides slot names, template mappings, group definitions, and render order
 * extracted from parsed theme.json configuration.
 */
final readonly class FrontEndSlotLayout implements SlotLayoutInterface
{
    /**
     * @param list<string>                                                              $slots         Slot names
     * @param array<string, string>                                                     $slotTemplates Slot-to-template mapping
     * @param array<string, array{slots: list<string>, wrapper?: string, class?: string}> $slotGroups    Group definitions
     * @param list<string>                                                              $renderOrder   Ordered layout items
     */
    public function __construct(
        private array $slots = [],
        private array $slotTemplates = [],
        private array $slotGroups = [],
        private array $renderOrder = [],
    ) {
    }

    /**
     * Create a FrontEndSlotLayout from parsed theme.json data.
     *
     * @param array<string, mixed> $data Parsed theme.json content
     */
    public static function fromThemeJson(array $data): self
    {
        /** @var list<string> $slots */
        $slots = $data['slots'] ?? [];

        /** @var array<string, string> $slotTemplates */
        $slotTemplates = $data['slot_templates'] ?? [];

        /** @var array<string, array{slots: list<string>, wrapper?: string, class?: string}> $slotGroups */
        $slotGroups = $data['slot_groups'] ?? [];

        /** @var list<string> $renderOrder */
        $renderOrder = $data['render_order'] ?? [];

        return new self(
            slots: $slots,
            slotTemplates: $slotTemplates,
            slotGroups: $slotGroups,
            renderOrder: $renderOrder,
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
