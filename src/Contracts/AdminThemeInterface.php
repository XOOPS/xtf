<?php

declare(strict_types=1);

namespace Xtf\Contracts;

/**
 * Semantic marker for admin-specific themes.
 *
 * All methods are inherited from ThemeInterface.
 * This interface exists so the theme resolver can distinguish
 * admin themes from frontend themes by type.
 */
interface AdminThemeInterface extends ThemeInterface
{
}
