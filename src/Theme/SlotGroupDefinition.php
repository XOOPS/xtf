<?php

declare(strict_types=1);

namespace Xtf\Theme;

/**
 * Typed value object for a slot group definition from theme.json.
 *
 * Replaces the raw array from theme.json's "slot_groups" section with a
 * strongly-typed, immutable data holder. Slot groups combine multiple
 * slots into a single rendered unit with a wrapper element.
 */
final readonly class SlotGroupDefinition
{
    /**
     * @param string       $name    Group name (e.g., "content_area")
     * @param list<string> $slots   Slot names or @group references (e.g., ["sidebar", "content"])
     * @param string       $wrapper HTML wrapper element (e.g., "div", "main", "section")
     * @param string       $class   CSS class for the wrapper element
     */
    public function __construct(
        public string $name,
        public array $slots,
        public string $wrapper = 'div',
        public string $class = '',
    ) {
        if (!in_array(strtolower($wrapper), ['div', 'main', 'section', 'article', 'aside', 'header', 'footer', 'nav'], true)) {
            throw new \InvalidArgumentException("Unsupported slot group wrapper '{$wrapper}'.");
        }
    }

    /**
     * Create a SlotGroupDefinition from a raw theme.json array entry.
     *
     * @param string               $name Group name
     * @param array<string, mixed> $data Raw array from theme.json slot_groups entry
     */
    public static function fromArray(string $name, array $data): self
    {
        /** @var list<string> $slots */
        $slots = $data['slots'] ?? [];

        $wrapper = isset($data['wrapper']) && is_string($data['wrapper'])
            ? $data['wrapper']
            : 'div';

        $class = isset($data['class']) && is_string($data['class'])
            ? $data['class']
            : '';

        return new self(
            name: $name,
            slots: $slots,
            wrapper: $wrapper,
            class: $class,
        );
    }
}
