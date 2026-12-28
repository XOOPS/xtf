<?php

declare(strict_types=1);

namespace Xtf\Widget;

use Xmf\Presentation\Widget\AbstractWidget;
use Xmf\Presentation\Widget\Attribute\Prop;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\RenderableWidgetInterface;
use Xtf\Enum\ChartType;

/**
 * Chart.js bar/line/doughnut/pie chart widget for dashboard panels.
 *
 * Renders a self-contained Chart.js chart with inline configuration.
 * Requires Chart.js to be loaded on the page for the chart to render;
 * gracefully degrades to an empty canvas when the library is absent.
 */
#[Widget(
    name: 'xtf:chart',
    title: 'Chart',
    category: 'dashboard',
    description: 'Chart.js bar/line/doughnut/pie chart',
)]
class ChartWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'select', options: ['bar' => 'bar', 'line' => 'line', 'doughnut' => 'doughnut', 'pie' => 'pie'], default: 'bar', label: 'Chart Type')]
    protected string $chartType = 'bar';

    #[Prop(type: 'string', default: '[]', label: 'Labels (JSON array)')]
    protected string $labels = '[]';

    #[Prop(type: 'string', default: '[]', label: 'Datasets (JSON array)')]
    protected string $datasets = '[]';

    #[Prop(type: 'string', default: '', label: 'Chart Title')]
    protected string $chartTitle = '';

    #[Prop(type: 'int', default: 300, min: 100, max: 800, label: 'Height (px)')]
    protected int $height = 300;

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $resolved = ChartType::tryFrom($this->chartType);
        $validatedType = $resolved !== null ? $resolved->value : ChartType::Bar->value;

        return [
            'chartType'  => $validatedType,
            'labels'     => $this->decodeJson($this->labels),
            'datasets'   => $this->decodeJson($this->datasets),
            'chartTitle' => $this->chartTitle,
            'height'     => $this->height,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $id       = 'xtf-chart-' . bin2hex(random_bytes(4));
        $type     = htmlspecialchars(self::str($data['chartType'] ?? 'bar'), ENT_QUOTES, 'UTF-8');
        $title    = htmlspecialchars(self::str($data['chartTitle'] ?? ''), ENT_QUOTES, 'UTF-8');
        $rawHeight = $data['height'] ?? 300;
        $height    = is_numeric($rawHeight) ? (int) $rawHeight : 300;
        $labels   = json_encode($data['labels'] ?? [], JSON_THROW_ON_ERROR);
        $datasets = json_encode($data['datasets'] ?? [], JSON_THROW_ON_ERROR);

        $titleHtml = $title !== ''
            ? "<div style=\"font-weight:600;font-size:1rem;margin-bottom:0.5rem;\">{$title}</div>"
            : '';

        return <<<HTML
            <div class="xtf-chart" style="padding:1rem;background:#fff;border-radius:8px;border:1px solid #e0e0e0;">
                {$titleHtml}
                <div style="position:relative;height:{$height}px;">
                    <canvas id="{$id}"></canvas>
                </div>
                <script>
                (function() {
                    if (typeof Chart === 'undefined') return;
                    new Chart(document.getElementById('{$id}'), {
                        type: '{$type}',
                        data: { labels: {$labels}, datasets: {$datasets} },
                        options: { responsive: true, maintainAspectRatio: false }
                    });
                })();
                </script>
            </div>
            HTML;
    }

    /**
     * Decode a JSON string, returning an empty array on failure.
     *
     * @return array<int|string, mixed>
     */
    private function decodeJson(string $json): array
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
