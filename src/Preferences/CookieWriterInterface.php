<?php

declare(strict_types=1);

namespace Xtf\Preferences;

interface CookieWriterInterface
{
    /** @param array<string, int|string|bool> $options */
    public function write(string $name, string $value, array $options): bool;
}
