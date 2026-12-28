<?php

declare(strict_types=1);

namespace Xtf\Preferences;

final readonly class CookiePolicy
{
    public function __construct(
        public int $maxAge = 31536000,
        public string $path = '/',
        public bool $secure = true,
        public bool $httpOnly = true,
        public string $sameSite = 'Lax',
        public ?string $domain = null,
    ) {
        if ($maxAge <= 0) {
            throw new \InvalidArgumentException('Cookie max age must be positive.');
        }
        if (!str_starts_with($path, '/')) {
            throw new \InvalidArgumentException('Cookie path must be absolute.');
        }
        if (!in_array($sameSite, ['Lax', 'Strict', 'None'], true)) {
            throw new \InvalidArgumentException('Cookie SameSite policy is invalid.');
        }
        if ($sameSite === 'None' && !$secure) {
            throw new \InvalidArgumentException('SameSite=None cookies must be secure.');
        }
    }

    /** Use only for preferences that client-side code must read. */
    public static function clientReadable(bool $secure = true): self
    {
        return new self(secure: $secure, httpOnly: false);
    }

    /** @return array<string, int|string|bool> */
    public function options(int $now): array
    {
        $options = [
            'expires' => $now + $this->maxAge,
            'path' => $this->path,
            'secure' => $this->secure,
            'httponly' => $this->httpOnly,
            'samesite' => $this->sameSite,
        ];
        if ($this->domain !== null) {
            $options['domain'] = $this->domain;
        }

        return $options;
    }
}
