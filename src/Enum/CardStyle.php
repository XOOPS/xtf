<?php

declare(strict_types=1);

namespace Xtf\Enum;

/**
 * Backed enum for theme card style preferences.
 */
enum CardStyle: string
{
    case Bordered = 'bordered';
    case Shadow = 'shadow';
    case Flat = 'flat';
}
