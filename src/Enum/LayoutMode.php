<?php

declare(strict_types=1);

namespace Xtf\Enum;

/**
 * Backed enum for theme layout mode preferences.
 */
enum LayoutMode: string
{
    case Default = 'default';
    case Wide = 'wide';
    case Compact = 'compact';
}
