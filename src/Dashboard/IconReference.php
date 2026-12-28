<?php

declare(strict_types=1);

namespace Xtf\Dashboard;

final readonly class IconReference implements \Stringable
{
    public function __construct(public string $cssClass)
    {
        if (preg_match('/\A[A-Za-z0-9_-]+(?: [A-Za-z0-9_-]+)*\z/', $cssClass) !== 1) {
            throw new \InvalidArgumentException('Icon class contains invalid characters.');
        }
    }

    public function __toString(): string
    {
        return $this->cssClass;
    }

    public function toHtml(): string
    {
        return '<i class="' . htmlspecialchars($this->cssClass, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" aria-hidden="true"></i>';
    }
}
