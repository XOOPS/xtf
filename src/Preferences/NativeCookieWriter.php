<?php

declare(strict_types=1);

namespace Xtf\Preferences;

final class NativeCookieWriter implements CookieWriterInterface
{
    public function write(string $name, string $value, array $options): bool
    {
        return setcookie($name, $value, $options);
    }
}
