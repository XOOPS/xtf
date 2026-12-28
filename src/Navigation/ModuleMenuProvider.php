<?php

declare(strict_types=1);

namespace Xtf\Navigation;

use Xtf\Contracts\MenuProviderInterface;
use XoopsDatabase;

/**
 * Returns installed active modules with admin access as menu items.
 *
 * Queries the XOOPS modules table for active modules that have an admin
 * interface (hasadmin=1, isactive=1). Each module becomes a menu item
 * linking to its admin entry point.
 */
final class ModuleMenuProvider implements MenuProviderInterface
{
    public function __construct(
        private readonly ?XoopsDatabase $db = null,
        private readonly ?IconNormalizer $iconNormalizer = null,
    ) {
    }

    /**
     * @return array<int, array{title: string, link: string, icon: string, children: array<int, mixed>}>
     */
    public function items(): array
    {
        if ($this->db === null) {
            return [];
        }

        /** @var string $baseUrl */
        $baseUrl = XOOPS_URL;

        $table = $this->db->prefix('modules');
        $sql = "SELECT name, dirname FROM {$table}"
             . " WHERE hasadmin = 1 AND isactive = 1"
             . " ORDER BY weight ASC, name ASC";

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }

        $normalizer = $this->iconNormalizer ?? new IconNormalizer();
        $items = [];

        while (($row = $this->db->fetchArray($result)) !== false) {
            $name = is_string($row['name'] ?? null) ? $row['name'] : '';
            $dirname = is_string($row['dirname'] ?? null) ? $row['dirname'] : '';

            if ($dirname === '') {
                continue;
            }

            // System module uses admin.php at root, not admin/index.php
            $link = $dirname === 'system'
                ? $baseUrl . '/modules/system/admin.php'
                : $baseUrl . '/modules/' . $dirname . '/admin/index.php';

            $items[] = [
                'title'    => $name,
                'link'     => $link,
                'icon'     => $normalizer->normalize($dirname),
                'children' => [],
            ];
        }

        $this->db->freeRecordSet($result);

        return $items;
    }
}
