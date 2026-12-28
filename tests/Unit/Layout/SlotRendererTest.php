<?php

declare(strict_types=1);

namespace Xtf\Tests\Unit\Layout;

use PHPUnit\Framework\TestCase;
use Xtf\Layout\SlotLayout;
use Xtf\Layout\SlotRenderer;

final class SlotRendererTest extends TestCase
{
    public function testGroupWrapperAndClassAreSafeForHtmlOutput(): void
    {
        $layout = new SlotLayout(
            slots: ['content'],
            slotTemplates: ['content' => 'slots/content.tpl'],
            slotGroups: [
                'main' => [
                    'slots' => ['content'],
                    'wrapper' => 'script',
                    'class' => 'layout" onmouseover="alert(1)',
                ],
            ],
            renderOrder: ['@main'],
        );

        $html = (new SlotRenderer($layout))->toTemplate();

        self::assertStringStartsWith('<div class="layout&quot; onmouseover=&quot;alert(1)">', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    public function testTemplatePathCannotBreakOutOfSmartyInclude(): void
    {
        $layout = new SlotLayout(
            slots: ['content'],
            slotTemplates: ['content' => 'slots/content.tpl"}><{php'],
            slotGroups: [],
            renderOrder: ['content'],
        );

        $this->expectException(\InvalidArgumentException::class);
        (new SlotRenderer($layout))->toTemplate();
    }
}
