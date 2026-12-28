<?php

declare(strict_types=1);

namespace Xtf\Scaffold;

/**
 * Returns template files for an admin theme scaffold.
 *
 * Each file uses {dirname}/{DIRNAME}/{Dirname} placeholders that are
 * replaced by ThemeGenerator with the actual theme directory name.
 */
final class AdminThemeTemplate
{
    /**
     * Return the map of relative path => file content for an admin theme.
     *
     * @return array<string, string>
     */
    public function files(): array
    {
        return [
            '{dirname}.php'             => $this->entryPoint(),
            'theme.tpl'                 => $this->themeTpl(),
            'theme.json'                => $this->themeJson(),
            'css/{dirname}.css'         => $this->css(),
            'js/theme.js'               => $this->js(),
            'xotpl/xo_head.tpl'         => $this->xoHead(),
            'xotpl/xo_sidebar.tpl'      => $this->xoSidebar(),
            'xotpl/xo_dashboard.tpl'    => $this->xoDashboard(),
            'xotpl/xo_page.tpl'         => $this->xoPage(),
            'xotpl/xo_footer.tpl'       => $this->xoFooter(),
            'language/english/main.php'  => $this->language(),
            'index.php'                 => $this->indexProtection(),
        ];
    }

    private function entryPoint(): string
    {
        return <<<'PHP'
<?php

declare(strict_types=1);

/**
 * XoopsGui{Dirname} — Admin theme entry point.
 *
 * Loaded by XOOPS core when this admin theme is selected.
 * Language prefix: _MI_{DIRNAME}_
 */
class XoopsGui{Dirname} extends XoopsGuiDefault
{
    /**
     * Theme directory name.
     */
    public function dirname(): string
    {
        return '{dirname}';
    }
}
PHP;
    }

    private function themeTpl(): string
    {
        return <<<'TPL'
<!DOCTYPE html>
<html lang="<{$xoops_langcode}>">
<head>
    <meta charset="<{$xoops_charset}>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><{$xoops_sitename|escape}> - Administration</title>
    <{include file="xotpl/xo_head.tpl"}>
</head>
<body class="{dirname}-admin">
    <{include file="xotpl/xo_sidebar.tpl"}>
    <main class="{dirname}-main">
        <{include file="xotpl/xo_page.tpl"}>
    </main>
    <{include file="xotpl/xo_footer.tpl"}>
</body>
</html>
TPL;
    }

    private function themeJson(): string
    {
        return json_encode([
            'name'    => '{Dirname} Admin',
            'version' => '1.0.0',
            'type'    => 'admin',
            'slots'   => ['head', 'sidebar', 'dashboard', 'page', 'footer'],
            'slot_templates' => [
                'head'      => 'xotpl/xo_head.tpl',
                'sidebar'   => 'xotpl/xo_sidebar.tpl',
                'dashboard' => 'xotpl/xo_dashboard.tpl',
                'page'      => 'xotpl/xo_page.tpl',
                'footer'    => 'xotpl/xo_footer.tpl',
            ],
            'assets' => [
                'css' => ['css/{dirname}.css'],
                'js'  => ['js/theme.js'],
            ],
            'options' => [
                'darkMode'        => true,
                'sidebarCollapse' => true,
            ],
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function css(): string
    {
        return <<<'CSS'
/* {Dirname} Admin Theme — Starter CSS */

:root {
    --{dirname}-bg: #f8f9fa;
    --{dirname}-sidebar-bg: #1e293b;
    --{dirname}-sidebar-text: #e2e8f0;
    --{dirname}-primary: #2563eb;
}

/* Dark mode overrides */
[data-theme="dark"] {
    --{dirname}-bg: #0f172a;
}

body.{dirname}-admin {
    margin: 0;
    font-family: system-ui, -apple-system, sans-serif;
    background: var(--{dirname}-bg);
}

.{dirname}-main {
    margin-left: 240px;
    padding: 1rem;
}
CSS;
    }

    private function js(): string
    {
        return <<<'JS'
/**
 * {Dirname} Admin Theme — JavaScript
 *
 * Dark mode toggle and sidebar collapse.
 */
document.addEventListener('DOMContentLoaded', function () {
    // Dark mode toggle
    const toggle = document.getElementById('{dirname}-dark-toggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            const current = document.documentElement.getAttribute('data-theme');
            document.documentElement.setAttribute('data-theme', current === 'dark' ? 'light' : 'dark');
        });
    }

    // Sidebar collapse
    const collapseBtn = document.getElementById('{dirname}-sidebar-toggle');
    if (collapseBtn) {
        collapseBtn.addEventListener('click', function () {
            document.body.classList.toggle('{dirname}-sidebar-collapsed');
        });
    }
});
JS;
    }

    private function xoHead(): string
    {
        return <<<'TPL'
<{* {Dirname} Admin — Header bar *}>
<link rel="stylesheet" href="<{$xoops_url}>/themes/<{$xoops_theme}>/css/{dirname}.css">
<script src="<{$xoops_url}>/themes/<{$xoops_theme}>/js/theme.js" defer></script>
TPL;
    }

    private function xoSidebar(): string
    {
        return <<<'TPL'
<{* {Dirname} Admin — Sidebar navigation *}>
<aside class="{dirname}-sidebar">
    <div class="{dirname}-sidebar__logo">
        <{$xoops_sitename|escape}>
    </div>
    <nav class="{dirname}-sidebar__nav">
        <{* Module menu items rendered by XOOPS core *}>
    </nav>
</aside>
TPL;
    }

    private function xoDashboard(): string
    {
        return <<<'TPL'
<{* {Dirname} Admin — Dashboard with widget placeholders *}>
<section class="{dirname}-dashboard">
    <h1><{$smarty.const._MI_{DIRNAME}_DASHBOARD}></h1>
    <div class="{dirname}-dashboard__widgets">
        <{* Dashboard widgets will be rendered here *}>
    </div>
</section>
TPL;
    }

    private function xoPage(): string
    {
        return <<<'TPL'
<{* {Dirname} Admin — Content wrapper *}>
<section class="{dirname}-page">
    <{$xoops_contents}>
</section>
TPL;
    }

    private function xoFooter(): string
    {
        return <<<'TPL'
<{* {Dirname} Admin — Footer *}>
<footer class="{dirname}-footer">
    <p>&copy; <{$xtf_year}> <{$xoops_sitename|escape}></p>
</footer>
TPL;
    }

    private function language(): string
    {
        return <<<'PHP'
<?php

declare(strict_types=1);

// {Dirname} Admin Theme — Language constants
define('_MI_{DIRNAME}_DASHBOARD', 'Dashboard');
define('_MI_{DIRNAME}_SIDEBAR_TOGGLE', 'Toggle Sidebar');
define('_MI_{DIRNAME}_DARK_MODE', 'Dark Mode');
PHP;
    }

    private function indexProtection(): string
    {
        return <<<'PHP'
<?php

header('HTTP/1.1 403 Forbidden');
exit;
PHP;
    }
}
