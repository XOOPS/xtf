<?php

declare(strict_types=1);

namespace Xtf\Customizer;

use Xtf\Contracts\PreferencesProviderInterface;
use Xtf\Contracts\SlotLayoutInterface;

/**
 * Manages slot visibility and ordering preferences for theme layouts.
 *
 * Allows admins to hide/show specific slots and define custom slot ordering,
 * with preferences persisted through a PreferencesProviderInterface backend.
 */
final class LayoutEditor
{
    public function __construct(
        private readonly PreferencesProviderInterface $provider,
        private readonly SlotLayoutInterface $layout,
    ) {
    }

    /**
     * Hide a slot by storing visibility preference as "0".
     */
    public function hideSlot(string $slotName): void
    {
        $this->provider->set($this->visibilityKey($slotName), '0');
    }

    /**
     * Show a slot by storing visibility preference as "1".
     */
    public function showSlot(string $slotName): void
    {
        $this->provider->set($this->visibilityKey($slotName), '1');
    }

    /**
     * Check whether a slot is visible.
     *
     * Reads preference "slot_{slotName}_visible", default true (all visible by default).
     */
    public function isSlotVisible(string $slotName): bool
    {
        $value = $this->provider->get($this->visibilityKey($slotName), '1');

        return $value !== '0';
    }

    /**
     * Return visible slots from the layout.
     *
     * @return string[] Visible slots in layout default order
     */
    public function getVisibleSlots(): array
    {
        return array_values(
            array_filter(
                $this->layout->slots(),
                fn(string $slot): bool => $this->isSlotVisible($slot),
            ),
        );
    }

    /**
     * Store a custom slot ordering.
     *
     * @param string[] $order Custom slot ordering
     */
    public function setSlotOrder(array $order): void
    {
        $this->provider->set('slot_order', json_encode($order, JSON_THROW_ON_ERROR));
    }

    /**
     * Return ordered visible slots.
     *
     * If a custom order is set, visible slots are reordered accordingly.
     * Slots present in the layout but not in the custom order are appended.
     * If no custom order is set, returns getVisibleSlots() in default order.
     *
     * @return string[] Ordered visible slots
     */
    public function getOrderedVisibleSlots(): array
    {
        $visibleSlots = $this->getVisibleSlots();

        $orderJson = $this->provider->get('slot_order');

        if (!is_string($orderJson)) {
            return $visibleSlots;
        }

        /** @var mixed $decoded */
        $decoded = json_decode($orderJson, true);

        if (!is_array($decoded)) {
            return $visibleSlots;
        }

        /** @var list<string> $customOrder */
        $customOrder = array_filter($decoded, 'is_string');
        $visibleSet = array_flip($visibleSlots);

        // Ordered slots: custom order filtered to visible only
        $ordered = [];
        foreach ($customOrder as $slot) {
            if (isset($visibleSet[$slot])) {
                $ordered[] = $slot;
                unset($visibleSet[$slot]);
            }
        }

        // Append remaining visible slots not in custom order (layout default order)
        foreach ($visibleSlots as $slot) {
            if (isset($visibleSet[$slot])) {
                $ordered[] = $slot;
            }
        }

        return $ordered;
    }

    /**
     * Build the preference key for a slot's visibility.
     */
    private function visibilityKey(string $slotName): string
    {
        return "slot_{$slotName}_visible";
    }
}
