<?php

declare(strict_types=1);

namespace Xtf\Tests\Unit\Preferences;

use PHPUnit\Framework\TestCase;
use Xtf\Preferences\CookiePolicy;
use Xtf\Preferences\CookieProvider;
use Xtf\Preferences\CookieWriterInterface;

final class CookieProviderTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_COOKIE['xtf_dark_mode']);
    }

    public function testWritesSecureHttpOnlyCookieByDefault(): void
    {
        $writer = new RecordingCookieWriter();
        $provider = new CookieProvider(writer: $writer);

        $provider->set('dark_mode', true);

        self::assertTrue($provider->get('dark_mode'));
        self::assertSame('xtf_dark_mode', $writer->name);
        self::assertSame('1', $writer->value);
        self::assertTrue($writer->options['secure']);
        self::assertTrue($writer->options['httponly']);
        self::assertSame('Lax', $writer->options['samesite']);
        self::assertSame('/', $writer->options['path']);
    }

    public function testClientReadablePolicyMustBeExplicit(): void
    {
        $writer = new RecordingCookieWriter();
        $provider = new CookieProvider(policy: CookiePolicy::clientReadable(), writer: $writer);

        $provider->set('color_scheme', 'green');

        self::assertFalse($writer->options['httponly']);
    }

    public function testRejectsInvalidCookieKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CookieProvider(writer: new RecordingCookieWriter()))->set("bad\r\nkey", 'value');
    }
}

final class RecordingCookieWriter implements CookieWriterInterface
{
    public string $name = '';
    public string $value = '';
    /** @var array<string, int|string|bool> */
    public array $options = [];

    public function write(string $name, string $value, array $options): bool
    {
        $this->name = $name;
        $this->value = $value;
        $this->options = $options;

        return true;
    }
}
