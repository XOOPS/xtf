<?php

declare(strict_types=1);

namespace Xtf\Tests\Unit\Asset;

use PHPUnit\Framework\TestCase;
use Xtf\Asset\RuntimeRegistry;

final class RuntimeRegistryTest extends TestCase
{
    public function testRequiringAlpineResolvesDepsFirstInOrder(): void
    {
        $registry = new RuntimeRegistry();
        $registry->require('alpine');

        self::assertSame(['alpine-morph', 'alpine-ajax', 'alpine'], $registry->resolve());
    }

    public function testRequiringTheSameHandleTwiceIsDeduped(): void
    {
        $registry = new RuntimeRegistry();
        $registry->require('htmx');
        $registry->require('htmx');

        self::assertSame(['htmx'], $registry->resolve());
    }

    public function testTwoModulesRequiringOverlappingHandlesProduceOneDedupedOrderedSet(): void
    {
        $registry = new RuntimeRegistry();
        $registry->require('alpine');       // module A
        $registry->require('alpine-ajax');  // module B

        self::assertSame(['alpine-morph', 'alpine-ajax', 'alpine'], $registry->resolve());
    }

    public function testRequiringUnknownHandleThrows(): void
    {
        $registry = new RuntimeRegistry();

        $this->expectException(\InvalidArgumentException::class);
        $registry->require('nope');
    }

    public function testRenderTagsForSingleHandleWithNoFingerprint(): void
    {
        $registry = new RuntimeRegistry();
        $registry->require('htmx');

        $html = $registry->renderTags('/xoops_lib');

        self::assertSame(
            '<script defer src="/xoops_lib/Frameworks/htmx/htmx.min.js"></script>',
            $html,
        );
    }

    public function testRenderTagsWithFingerprintAppendsVersionQueryString(): void
    {
        $registry = new RuntimeRegistry();
        $registry->require('htmx');

        $html = $registry->renderTags('/xoops_lib', static fn (string $file): string => 'abc');

        self::assertStringContainsString('src="/xoops_lib/Frameworks/htmx/htmx.min.js?v=abc"', $html);
    }

    public function testEmptyRegistryRenderTagsReturnsEmptyString(): void
    {
        $registry = new RuntimeRegistry();

        self::assertSame('', $registry->renderTags('/xoops_lib'));
    }

    public function testCyclicMapThrowsLogicExceptionOnResolve(): void
    {
        $registry = new RuntimeRegistry([
            'a' => ['file' => 'a.js', 'deps' => ['b'], 'defer' => true],
            'b' => ['file' => 'b.js', 'deps' => ['a'], 'defer' => true],
        ]);
        $registry->require('a');

        $this->expectException(\LogicException::class);
        $registry->resolve();
    }
}
