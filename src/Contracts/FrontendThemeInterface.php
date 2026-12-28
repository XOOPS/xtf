<?php

declare(strict_types=1);

namespace Xtf\Contracts;

/**
 * Semantic marker for frontend-specific themes.
 *
 * All methods are inherited from ThemeInterface.
 * This interface exists so the theme resolver can distinguish
 * frontend themes from admin themes by type.
 */
interface FrontendThemeInterface extends ThemeInterface
{
}
