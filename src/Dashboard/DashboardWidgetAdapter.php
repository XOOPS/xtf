<?php

declare(strict_types=1);

namespace Xtf\Dashboard;

use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\RenderableWidgetInterface;
use Xmf\Presentation\Widget\WidgetInterface;

/**
 * Wraps a ModernThemeWidgetInterface as an XMF-compatible widget.
 *
 * Adapts the dashboard widget contract to the XMF Presentation\Widget
 * pipeline, enabling dashboard widgets to participate in the unified
 * widget rendering system.
 */
final class DashboardWidgetAdapter implements WidgetInterface, RenderableWidgetInterface
{
    /** @var array<string, mixed> */
    private readonly array $config;

    /**
     * @param array<string, mixed> $config Widget config from DashboardWidgetInterface::getWidgetConfig()
     */
    public function __construct(
        private readonly ModernThemeWidgetInterface $widget,
        private readonly string $dirname,
        array $config = [],
    ) {
        $this->config = $config;
    }

    public function name(): string
    {
        return "dashboard:{$this->dirname}";
    }

    public function title(): string
    {
        $data = $this->widget->getWidgetData();
        $title = $data['title'] ?? null;

        return is_scalar($title) || $title instanceof \Stringable
            ? (string) $title
            : $this->dirname;
    }

    public function category(): string
    {
        return 'dashboard';
    }

    public function propSchema(): PropSchema
    {
        return new PropSchema([]);
    }

    /** @return array<string, mixed> */
    public function props(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return $this->widget->getWidgetData();
    }

    public function isVisible(): bool
    {
        return $this->widget->isWidgetEnabled();
    }

    /**
     * @param array<string, mixed>|null $precomputedData
     * @return array<string, mixed>
     */
    public function toViewModel(?array $precomputedData = null): array
    {
        return $precomputedData ?? $this->getData();
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $title = self::esc(self::str($data['title'] ?? $this->dirname));
        $rawIcon = $data['icon'] ?? '';
        $icon = $rawIcon instanceof IconReference
            ? $rawIcon->toHtml()
            : self::esc(self::str($rawIcon));
        $adminUrl = self::esc(self::safeUrl(self::str($data['admin_url'] ?? '')));

        // Card header
        $header = '<div style="display:flex;align-items:center;justify-content:space-between;'
            . 'padding:0.75rem 1rem;border-bottom:1px solid #dee2e6;background:#f8f9fa;">';
        $header .= '<div style="display:flex;align-items:center;gap:0.5rem;">';
        $header .= '<span style="font-size:1.25rem;">' . $icon . '</span>';
        $header .= '<strong>' . $title . '</strong>';
        $header .= '</div>';
        if ($adminUrl !== '') {
            $header .= '<a href="' . $adminUrl . '" style="color:#0d6efd;text-decoration:none;'
                . 'font-size:0.85rem;">Manage</a>';
        }
        $header .= '</div>';

        // Stats grid
        $statsHtml = '';
        if (isset($data['stats']) && is_array($data['stats']) && $data['stats'] !== []) {
            $statsHtml .= '<div style="display:flex;gap:1rem;padding:0.75rem 1rem;'
                . 'border-bottom:1px solid #dee2e6;">';
            foreach ($data['stats'] as $label => $value) {
                $safeLabel = self::esc(self::str($label));
                $safeValue = self::esc(self::str($value));
                $statsHtml .= '<div style="text-align:center;flex:1;">';
                $statsHtml .= '<div style="font-size:1.5rem;font-weight:700;color:#212529;">'
                    . $safeValue . '</div>';
                $statsHtml .= '<div style="font-size:0.75rem;color:#6c757d;text-transform:uppercase;">'
                    . $safeLabel . '</div>';
                $statsHtml .= '</div>';
            }
            $statsHtml .= '</div>';
        }

        // Recent items list
        $recentHtml = '';
        if (isset($data['recent']) && is_array($data['recent']) && $data['recent'] !== []) {
            $recentHtml .= '<div style="padding:0.5rem 1rem;">';
            foreach ($data['recent'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $recentHtml .= $this->renderRecentItem($item);
            }
            $recentHtml .= '</div>';
        }

        // Assemble card
        return '<div style="border:1px solid #dee2e6;border-radius:0.375rem;'
            . 'overflow:hidden;background:#fff;margin-bottom:1rem;">'
            . $header . $statsHtml . $recentHtml
            . '</div>';
    }

    public function getPriority(): int
    {
        return $this->widget->getWidgetPriority();
    }

    /**
     * Return widget configuration from DashboardWidgetInterface::getWidgetConfig().
     *
     * Empty array when the wrapped widget does not implement DashboardWidgetInterface.
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        return $this->config;
    }

    /**
     * Render a single recent item row.
     *
     * @param array<string|int, mixed> $item
     */
    private function renderRecentItem(array $item): string
    {
        $itemTitle = self::esc(self::str($item['title'] ?? ''));
        $status = self::esc(self::str($item['status'] ?? ''));
        $statusClass = self::str($item['status_class'] ?? 'secondary');
        $badgeColor = match ($statusClass) {
            'success' => '#198754',
            'warning' => '#ffc107',
            'danger'  => '#dc3545',
            'info'    => '#0dcaf0',
            'primary' => '#0d6efd',
            default   => '#6c757d',
        };
        $badgeTextColor = $statusClass === 'warning' ? '#000' : '#fff';

        $html = '<div style="display:flex;align-items:center;'
            . 'justify-content:space-between;padding:0.375rem 0;'
            . 'border-bottom:1px solid #f0f0f0;">';
        $html .= '<span style="font-size:0.875rem;">' . $itemTitle . '</span>';
        if ($status !== '') {
            $html .= '<span style="display:inline-block;padding:0.15rem 0.5rem;'
                . 'font-size:0.7rem;border-radius:0.25rem;background:'
                . $badgeColor . ';color:' . $badgeTextColor . ';">'
                . $status . '</span>';
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * Safely convert a mixed value to string.
     */
    private static function str(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }
        if (is_scalar($value) || $value instanceof \Stringable) {
            return (string) $value;
        }

        return '';
    }

    /**
     * HTML-escape a string for safe output.
     */
    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function safeUrl(string $url): string
    {
        if ($url === '' || str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return $url;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true) ? $url : '';
    }
}
