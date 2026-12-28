<?php

declare(strict_types=1);

namespace Xtf\Layout;

use Psr\Log\LoggerInterface;
use Xtf\Contracts\SlotLayoutInterface;
use Xtf\Marketplace\SlotPlacementManager;

/**
 * Generates Smarty template output from a SlotLayoutInterface.
 *
 * Takes a slot layout and produces `<{include}>` directives following
 * the render order, expanding group references recursively and wrapping
 * them in their configured HTML container elements.
 *
 * Optionally integrates with SlotPlacementManager (Tier 3) to append
 * marketplace widget tags after each slot's template include.
 */
final class SlotRenderer
{
    /** @var array<string, string> Runtime slot template overrides */
    private array $overrides = [];

    private ?SlotPlacementManager $placementManager = null;
    private ?WidgetRendererInterface $widgetRenderer = null;
    private ?LoggerInterface $logger = null;

    /**
     * @param SlotLayoutInterface $layout           The slot layout to render
     * @param string              $templateBasePath  Optional path prefix for template filenames
     */
    public function __construct(
        private readonly SlotLayoutInterface $layout,
        private readonly string $templateBasePath = '',
    ) {
    }

    /**
     * Set the placement manager for Tier 3 marketplace widget integration.
     *
     * When set, toTemplate() will automatically append widget tags after
     * each slot's include directive for any widgets placed in that slot.
     */
    public function setPlacementManager(SlotPlacementManager $manager): void
    {
        $this->placementManager = $manager;
    }

    public function setWidgetRenderer(WidgetRendererInterface $renderer): void
    {
        $this->widgetRenderer = $renderer;
    }

    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    /**
     * Render all placed widgets in a slot to final HTML.
     *
     * Each widget is wrapped in a try/catch error boundary and a stable
     * <div class="xtf-slot-widget"> wrapper for CSS targeting and debugging.
     */
    public function renderSlotHtml(string $slotName): string
    {
        if ($this->placementManager === null) {
            $this->logger?->debug('SlotRenderer: no PlacementManager', ['slot' => $slotName]);
            return '';
        }
        if ($this->widgetRenderer === null) {
            $this->logger?->debug('SlotRenderer: no WidgetRenderer', ['slot' => $slotName]);
            return '';
        }

        $placements = $this->placementManager->getPlacementsForSlot($slotName);

        if (count($placements) > 10) {
            $this->logger?->warning('High placement count in slot', [
                'slot' => $slotName,
                'count' => count($placements),
                'theme_id' => $this->placementManager->getThemeId(),
            ]);
        }

        $html = '';

        foreach ($placements as $placement) {
            $placementId = (int) $placement['id'];
            $widgetName = $placement['widget_name'];
            $safeWidget = htmlspecialchars($widgetName, ENT_QUOTES, 'UTF-8');
            $safeSlot = htmlspecialchars($slotName, ENT_QUOTES, 'UTF-8');

            try {
                $result = $this->widgetRenderer->render(
                    $widgetName,
                    $placement['widget_props'] ?? [],
                    $placement['widget_variant'] ?? null,
                    eager: true,
                );
                $html .= '<div class="xtf-slot-widget"'
                    . ' data-slot="' . $safeSlot . '"'
                    . ' data-placement-id="' . $placementId . '"'
                    . ' data-widget="' . $safeWidget . '"'
                    . '>' . $result->html . '</div>';
            } catch (\Throwable $e) {
                $this->logger?->error('Widget render failed', [
                    'slot' => $slotName,
                    'widget' => $widgetName,
                    'placement_id' => $placementId,
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                ]);
                $html .= '<!-- widget render failed: ' . $safeWidget
                    . ' (placement=' . $placementId . ', slot=' . $slotName . ') -->';
            }
        }

        return $html;
    }

    /**
     * Get Smarty widget tags for widgets placed in a specific slot via Tier 3.
     *
     * Returns empty string if no placement manager set or no placements exist.
     * Each placement produces: <{widget name="{widget_name}" variant="{variant}" {prop_key}="{prop_value}" ...}>
     */
    public function getPlacedWidgetTags(string $slotName): string
    {
        if ($this->placementManager === null) {
            return '';
        }

        $placements = $this->placementManager->getPlacementsForSlot($slotName);

        if ($placements === []) {
            return '';
        }

        $tags = [];

        foreach ($placements as $placement) {
            $tags[] = $this->buildWidgetTag($placement);
        }

        return implode("\n", $tags);
    }

    /**
     * Override a specific slot's template at runtime.
     *
     * @param string $name         Slot name to override
     * @param string $templatePath New template path for the slot
     */
    public function overrideSlot(string $name, string $templatePath): void
    {
        $this->overrides[$name] = $templatePath;
    }

    /**
     * Generate the complete Smarty template output following render_order.
     *
     * Simple slots produce `<{include file="$theme_tpl/path.tpl"}>` lines.
     * Group references (@name) expand to wrapped elements containing their slots.
     * Nested group references expand recursively.
     */
    public function toTemplate(): string
    {
        $renderOrder = $this->layout->renderOrder();

        if ($renderOrder === []) {
            return '';
        }

        $lines = $this->renderItems($renderOrder, []);

        return implode("\n", $lines);
    }

    /**
     * Render a list of items (slot names or @group references).
     *
     * @param array<string>  $items
     * @param array<string>  $visited Group names currently being expanded (circular reference guard)
     *
     * @return list<string> Lines of Smarty template output
     *
     * @throws \RuntimeException If a circular slot group reference is detected
     */
    private function renderItems(array $items, array $visited): array
    {
        $lines = [];

        foreach ($items as $item) {
            if (str_starts_with($item, '@')) {
                $groupName = substr($item, 1);
                $groupLines = $this->renderGroup($groupName, $visited);
                array_push($lines, ...$groupLines);
            } else {
                $lines[] = $this->renderSlotInclude($item);

                // Append placed widget tags after the slot include
                $widgetTags = $this->getPlacedWidgetTags($item);
                if ($widgetTags !== '') {
                    $lines[] = $widgetTags;
                }
            }
        }

        return $lines;
    }

    /**
     * Render a slot group: opening wrapper tag, child items, closing tag.
     *
     * @param array<string> $visited Group names currently being expanded
     *
     * @return list<string>
     *
     * @throws \RuntimeException If a circular slot group reference is detected
     */
    private function renderGroup(string $groupName, array $visited): array
    {
        if (in_array($groupName, $visited, true)) {
            $path = implode(' -> @', $visited) . ' -> @' . $groupName;
            throw new \RuntimeException("Circular slot group reference: {$path}");
        }

        $groups = $this->layout->slotGroups();

        if (!isset($groups[$groupName])) {
            return [];
        }

        $group = $groups[$groupName];
        $wrapper = $this->safeWrapper($group['wrapper'] ?? 'div');
        $class = $group['class'] ?? '';
        $slots = $group['slots'] ?? [];

        $lines = [];

        // Opening tag
        if ($class !== '') {
            $lines[] = sprintf(
                '<%s class="%s">',
                $wrapper,
                htmlspecialchars($class, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            );
        } else {
            $lines[] = sprintf('<%s>', $wrapper);
        }

        // Render child items (may include nested @group refs)
        $childLines = $this->renderItems($slots, [...$visited, $groupName]);
        array_push($lines, ...$childLines);

        // Closing tag
        $lines[] = sprintf('</%s>', $wrapper);

        return $lines;
    }

    /**
     * Render a single slot as a Smarty include directive.
     */
    private function renderSlotInclude(string $slotName): string
    {
        $templates = $this->layout->slotTemplates();

        // Use override if set, otherwise use layout template
        $templatePath = $this->overrides[$slotName] ?? ($templates[$slotName] ?? '');

        // Apply base path prefix
        if ($this->templateBasePath !== '') {
            $templatePath = $this->templateBasePath . '/' . $templatePath;
        }

        return sprintf('<{include file="$theme_tpl/%s"}>', $this->safeTemplatePath($templatePath));
    }

    private function safeWrapper(string $wrapper): string
    {
        $wrapper = strtolower($wrapper);
        return in_array($wrapper, ['div', 'main', 'section', 'article', 'aside', 'header', 'footer', 'nav'], true)
            ? $wrapper
            : 'div';
    }

    private function safeTemplatePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        if (
            $path === ''
            || str_starts_with($path, '/')
            || str_contains($path, '../')
            || preg_match('/\A[A-Za-z0-9_.\/-]+\.tpl\z/', $path) !== 1
        ) {
            throw new \InvalidArgumentException("Invalid slot template path '{$path}'.");
        }

        return $path;
    }

    /** Pattern for valid Smarty attribute keys: starts with letter or underscore, then alphanumeric/underscore/colon/hyphen */
    private const VALID_PROP_KEY_PATTERN = '/^[A-Za-z_][A-Za-z0-9_:\-]*$/';

    /**
     * Build a Smarty widget tag from a placement record.
     *
     * Widget names, variants, and prop values are escaped to prevent
     * malformed DB data from breaking Smarty template syntax. Prop keys
     * are validated against a safe pattern and invalid keys are skipped.
     *
     * @param array{id: int, widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int} $placement
     */
    private function buildWidgetTag(array $placement): string
    {
        $parts = [sprintf('name="%s"', $this->escapeSmartyAttr($placement['widget_name']))];

        if ($placement['widget_variant'] !== null) {
            $parts[] = sprintf('variant="%s"', $this->escapeSmartyAttr($placement['widget_variant']));
        }

        foreach ($placement['widget_props'] as $key => $value) {
            $stringKey = (string) $key;
            if (preg_match(self::VALID_PROP_KEY_PATTERN, $stringKey) !== 1) {
                continue;
            }

            $stringValue = is_scalar($value) ? (string) $value : '';
            $parts[] = sprintf('%s="%s"', $stringKey, $this->escapeSmartyAttr($stringValue));
        }

        return '<{widget ' . implode(' ', $parts) . '}>';
    }

    /**
     * Escape a value for safe inclusion inside a Smarty tag attribute.
     *
     * Replaces characters that could break template parsing:
     * - `"` → `&quot;` (prevents attribute breakout)
     * - `<` / `>` → `&lt;` / `&gt;` (prevents HTML injection)
     * - `{` / `}` → `&#123;` / `&#125;` (prevents Smarty delimiter injection)
     */
    private function escapeSmartyAttr(string $value): string
    {
        return strtr($value, [
            '"' => '&quot;',
            '<' => '&lt;',
            '>' => '&gt;',
            '{' => '&#123;',
            '}' => '&#125;',
        ]);
    }
}
