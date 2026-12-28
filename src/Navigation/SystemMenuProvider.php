<?php

declare(strict_types=1);

namespace Xtf\Navigation;

use Xtf\Contracts\MenuProviderInterface;

/**
 * Returns fixed XOOPS system admin menu items.
 *
 * These are static entries that appear in every admin menu: Home (frontend),
 * Dashboard (admin panel), and Logout.
 */
final class SystemMenuProvider implements MenuProviderInterface
{
    /**
     * @return array<int, array{title: string, link: string, icon: string, children: array<int, mixed>}>
     */
    public function items(): array
    {
        /** @var string $baseUrl */
        $baseUrl = XOOPS_URL;

        return [
            [
                'title'    => 'Home',
                'link'     => $baseUrl . '/',
                'icon'     => 'bi-house',
                'children' => [],
            ],
            [
                'title'    => 'Dashboard',
                'link'     => $baseUrl . '/admin.php',
                'icon'     => 'bi-speedometer2',
                'children' => [],
            ],
            [
                'title'    => 'Logout',
                'link'     => $baseUrl . '/user.php?op=logout',
                'icon'     => 'bi-box-arrow-right',
                'children' => [],
            ],
        ];
    }
}
