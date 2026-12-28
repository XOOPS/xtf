<?php

declare(strict_types=1);

namespace Xtf\Navigation;

/**
 * Generates breadcrumb arrays from current XOOPS context.
 *
 * Breadcrumbs always start with the Dashboard entry. If a module
 * directory is provided (or detected from $GLOBALS['xoopsModule']),
 * a module entry is added. An optional page title is appended as
 * the final (non-linked) breadcrumb.
 */
final class BreadcrumbBuilder
{
    /**
     * Build a breadcrumb trail for the current admin page.
     *
     * @param string|null $moduleDir Module directory name (e.g., "xmfblog").
     *                               Falls back to $GLOBALS['xoopsModule'] if null.
     * @param string|null $pageTitle Current page title (e.g., "Edit Post").
     *                               Appended as the last breadcrumb with no link.
     *
     * @return list<array{title: string, link: string}> Ordered breadcrumb entries
     */
    public function build(?string $moduleDir = null, ?string $pageTitle = null): array
    {
        /** @var string $baseUrl */
        $baseUrl = XOOPS_URL;

        $crumbs = [];

        // Always start with Dashboard
        $crumbs[] = [
            'title' => 'Dashboard',
            'link'  => $baseUrl . '/admin.php',
        ];

        // Resolve module context
        $resolvedDir = $moduleDir;
        $moduleName = null;

        if ($resolvedDir === null && isset($GLOBALS['xoopsModule']) && $GLOBALS['xoopsModule'] instanceof \XoopsModule) {
            $dirname = $GLOBALS['xoopsModule']->getVar('dirname');
            $resolvedDir = is_string($dirname) ? $dirname : '';
            $name = $GLOBALS['xoopsModule']->getVar('name');
            $moduleName = is_string($name) ? $name : '';
        }

        if ($resolvedDir !== null && $resolvedDir !== '') {
            // If we got dirname from explicit param, resolve name via XoopsModule
            if ($moduleName === null) {
                $module = \XoopsModule::getByDirname($resolvedDir);
                if ($module !== false) {
                    $name = $module->getVar('name');
                    $moduleName = is_string($name) ? $name : ucfirst($resolvedDir);
                } else {
                    $moduleName = ucfirst($resolvedDir);
                }
            }

            $crumbs[] = [
                'title' => $moduleName,
                'link'  => $baseUrl . '/modules/' . $resolvedDir . '/admin/index.php',
            ];
        }

        // Append page title as the last breadcrumb (no link)
        if ($pageTitle !== null && $pageTitle !== '') {
            $crumbs[] = [
                'title' => $pageTitle,
                'link'  => '',
            ];
        }

        return $crumbs;
    }
}
