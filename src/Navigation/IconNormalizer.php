<?php

declare(strict_types=1);

namespace Xtf\Navigation;

/**
 * Maps PNG icon filenames (used by XOOPS modules) to Bootstrap Icons CSS classes.
 *
 * XOOPS admin menus reference icons as PNG filenames (e.g., "home.png").
 * This normalizer translates those to Bootstrap Icons class names for
 * modern theme rendering.
 */
final class IconNormalizer
{
    /** @var array<string, string> PNG filename stem => Bootstrap Icons class */
    private const ICON_MAP = [
        'home'         => 'bi-house',
        'users'        => 'bi-people',
        'user'         => 'bi-person',
        'category'     => 'bi-folder',
        'content'      => 'bi-file-text',
        'database'     => 'bi-database',
        'help'         => 'bi-question-circle',
        'about'        => 'bi-info-circle',
        'block'        => 'bi-grid',
        'view_text'    => 'bi-eye',
        'permissions'  => 'bi-shield-lock',
        'editcopy'     => 'bi-clipboard',
        'mail_foward'  => 'bi-envelope',
        'mail_forward' => 'bi-envelope',
        'prefs'        => 'bi-gear',
        'search'       => 'bi-search',
        'stats'        => 'bi-bar-chart',
        'comments'     => 'bi-chat',
        'image'        => 'bi-image',
        'edit'         => 'bi-pencil',
        'delete'       => 'bi-trash',
        'add'          => 'bi-plus-circle',
        'folder'       => 'bi-folder2',
        'file'         => 'bi-file-earmark',
        'download'     => 'bi-download',
        'upload'       => 'bi-upload',
        'link'         => 'bi-link',
        'calendar'     => 'bi-calendar',
        'clock'        => 'bi-clock',
        'star'         => 'bi-star',
        'heart'        => 'bi-heart',
        'check'        => 'bi-check-circle',
        'warning'      => 'bi-exclamation-triangle',
        'error'        => 'bi-x-circle',
        'info'         => 'bi-info-circle',
        'lock'         => 'bi-lock',
        'unlock'       => 'bi-unlock',
        'key'          => 'bi-key',
        'globe'        => 'bi-globe',
        'chart'        => 'bi-graph-up',
        'dashboard'    => 'bi-speedometer2',
        'settings'     => 'bi-sliders',
        'module'       => 'bi-box',
        'plugin'       => 'bi-puzzle',
        'theme'        => 'bi-palette',
        'language'     => 'bi-translate',
        'notification' => 'bi-bell',
        'log'          => 'bi-journal-text',
        'backup'       => 'bi-cloud-arrow-up',
        'restore'      => 'bi-cloud-arrow-down',
        'update'       => 'bi-arrow-repeat',
        'maintenance'  => 'bi-wrench',
    ];

    private const FALLBACK = 'bi-box';

    /**
     * Normalize a XOOPS icon filename to a Bootstrap Icons CSS class.
     *
     * Strips .png extension if present, lowercases the name, and looks
     * up the mapping. Returns the fallback icon for unknown names.
     *
     * @param string $name Icon filename or stem (e.g., "home.png" or "home")
     *
     * @return string Bootstrap Icons CSS class (e.g., "bi-house")
     */
    public function normalize(string $name): string
    {
        // Strip .png extension if present
        $name = strtolower($name);
        if (str_ends_with($name, '.png')) {
            $name = substr($name, 0, -4);
        }

        return self::ICON_MAP[$name] ?? self::FALLBACK;
    }

    /**
     * Returns the full icon mapping array.
     *
     * @return array<string, string> Mapping of icon stems to Bootstrap Icons classes
     */
    public static function allMappings(): array
    {
        return self::ICON_MAP;
    }
}
