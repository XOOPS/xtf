<?php

declare(strict_types=1);

namespace Xtf\Tests\Unit\Dashboard;

use PHPUnit\Framework\TestCase;
use Xtf\Dashboard\DashboardWidgetAdapter;
use Xtf\Dashboard\IconReference;
use Xtf\Dashboard\ModernThemeWidgetInterface;

final class DashboardWidgetAdapterTest extends TestCase
{
    public function testRawIconMarkupAndUnsafeAdminUrlAreNotTrusted(): void
    {
        $data = [
            'title' => 'Widget',
            'icon' => '<img src=x onerror=alert(1)>',
            'admin_url' => 'javascript:alert(1)',
        ];
        $html = $this->adapter($data)->renderHtml($data);

        self::assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString('javascript:', $html);
    }

    public function testTypedIconReferenceRendersControlledMarkup(): void
    {
        $data = [
            'title' => 'Widget',
            'icon' => new IconReference('bi bi-house'),
            'admin_url' => '/modules/example/admin/',
        ];
        $html = $this->adapter($data)->renderHtml($data);

        self::assertStringContainsString('<i class="bi bi-house" aria-hidden="true"></i>', $html);
        self::assertStringContainsString('href="/modules/example/admin/"', $html);
    }

    /** @param array<string, mixed> $data */
    private function adapter(array $data): DashboardWidgetAdapter
    {
        $widget = new class($data) implements ModernThemeWidgetInterface {
            /** @param array<string, mixed> $data */
            public function __construct(private readonly array $data)
            {
            }

            public function getWidgetData(): array
            {
                return $this->data;
            }

            public function getWidgetPriority(): int
            {
                return 50;
            }

            public function isWidgetEnabled(): bool
            {
                return true;
            }
        };

        return new DashboardWidgetAdapter($widget, 'example');
    }
}
