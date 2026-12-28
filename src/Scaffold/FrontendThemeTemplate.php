<?php

declare(strict_types=1);

namespace Xtf\Scaffold;

/**
 * Returns template files for a frontend theme scaffold.
 *
 * Each file uses {dirname}/{DIRNAME}/{Dirname} placeholders that are
 * replaced by ThemeGenerator with the actual theme directory name.
 */
final class FrontendThemeTemplate
{
    /**
     * Return the map of relative path => file content for a frontend theme.
     *
     * @return array<string, string>
     */
    public function files(): array
    {
        return [
            'theme.tpl'                   => $this->themeTpl(),
            'theme.json'                  => $this->themeJson(),
            'theme_autorun.php'           => $this->autorun(),
            'style.css'                   => $this->styleCss(),
            'css/theme.css'               => $this->themeCss(),
            'css/dark.css'                => $this->darkCss(),
            'js/theme.js'                 => $this->themeJs(),
            'js/preferences.js'           => $this->preferencesJs(),
            'tpl/header.tpl'              => $this->headerTpl(),
            'tpl/nav-menu.tpl'            => $this->navMenuTpl(),
            'tpl/hero.tpl'                => $this->heroTpl(),
            'tpl/content.tpl'             => $this->contentTpl(),
            'tpl/footer.tpl'              => $this->footerTpl(),
            'tpl/sidebar.tpl'             => $this->sidebarTpl(),
            'tpl/preferences-panel.tpl'   => $this->preferencesPanelTpl(),
            'language/english/main.php'    => $this->language(),
            'index.php'                   => $this->indexProtection(),
        ];
    }

    private function themeTpl(): string
    {
        return <<<'TPL'
<!DOCTYPE html>
<html lang="<{$xoops_langcode}>">
<head>
    <meta charset="<{$xoops_charset}>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><{$xoops_pagetitle|escape}> - <{$xoops_sitename|escape}></title>
    <link rel="stylesheet" href="<{$xoops_url}>/themes/<{$xoops_theme}>/css/theme.css">
    <link rel="stylesheet" href="<{$xoops_url}>/themes/<{$xoops_theme}>/css/dark.css" media="(prefers-color-scheme: dark)">
    <{$xoops_module_header}>
</head>
<body class="{dirname}-theme">
    <{include file="$xoops_theme/tpl/header.tpl"}>
    <{include file="$xoops_theme/tpl/hero.tpl"}>
    <{include file="$xoops_theme/tpl/content.tpl"}>
    <{include file="$xoops_theme/tpl/footer.tpl"}>
    <{include file="$xoops_theme/tpl/preferences-panel.tpl"}>
    <script src="<{$xoops_url}>/themes/<{$xoops_theme}>/js/theme.js" defer></script>
    <script src="<{$xoops_url}>/themes/<{$xoops_theme}>/js/preferences.js" defer></script>
</body>
</html>
TPL;
    }

    private function themeJson(): string
    {
        return json_encode([
            'name'    => '{Dirname} Theme',
            'version' => '1.0.0',
            'type'    => 'frontend',
            'slots'   => ['header', 'hero', 'sidebar', 'content', 'footer'],
            'slot_templates' => [
                'header'  => 'tpl/header.tpl',
                'hero'    => 'tpl/hero.tpl',
                'sidebar' => 'tpl/sidebar.tpl',
                'content' => 'tpl/content.tpl',
                'footer'  => 'tpl/footer.tpl',
            ],
            'assets' => [
                'css' => ['css/theme.css', 'css/dark.css'],
                'js'  => ['js/theme.js', 'js/preferences.js'],
            ],
            'options' => [
                'darkMode'     => true,
                'stickyHeader' => true,
            ],
            'preferences' => [
                'dark_mode' => [
                    'default'           => false,
                    'user_overridable'  => true,
                ],
                'color_scheme' => [
                    'default'           => 'blue',
                    'user_overridable'  => true,
                ],
            ],
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function autorun(): string
    {
        return <<<'PHP'
<?php

declare(strict_types=1);

/**
 * {Dirname} Theme — Bootstrap file.
 *
 * Loaded automatically by XOOPS when this theme is active.
 * Use this to register XTF services and event listeners.
 */

// Load XTF services if available
if (class_exists(\Xtf\Xtf::class)) {
    // XTF is available — register theme services here
}
PHP;
    }

    private function styleCss(): string
    {
        return <<<'CSS'
/* {Dirname} Theme — Empty marker (XOOPS requires this file to detect themes) */
CSS;
    }

    private function themeCss(): string
    {
        return <<<'CSS'
/* {Dirname} Theme — CSS Grid layout with custom properties */

:root {
    --{dirname}-primary: #2563eb;
    --{dirname}-bg: #ffffff;
    --{dirname}-text: #1e293b;
    --{dirname}-sidebar-width: 280px;
    --{dirname}-header-height: 64px;
}

body.{dirname}-theme {
    margin: 0;
    font-family: system-ui, -apple-system, sans-serif;
    color: var(--{dirname}-text);
    background: var(--{dirname}-bg);
}

.{dirname}-header {
    position: sticky;
    top: 0;
    z-index: 100;
    background: var(--{dirname}-primary);
    color: #fff;
    height: var(--{dirname}-header-height);
    display: flex;
    align-items: center;
    padding: 0 1rem;
}

.{dirname}-content {
    display: grid;
    gap: 1.5rem;
    max-width: 1200px;
    margin: 1.5rem auto;
    padding: 0 1rem;
}

.{dirname}-content.has-left-sidebar {
    grid-template-columns: var(--{dirname}-sidebar-width) minmax(0, 1fr);
}

.{dirname}-content.has-right-sidebar {
    grid-template-columns: minmax(0, 1fr) var(--{dirname}-sidebar-width);
}

.{dirname}-content.has-left-sidebar.has-right-sidebar {
    grid-template-columns: var(--{dirname}-sidebar-width) minmax(0, 1fr) var(--{dirname}-sidebar-width);
}

.{dirname}-content__sidebar {
    align-self: start;
}

.{dirname}-block {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    margin-bottom: 1rem;
    padding: 1rem;
}

.{dirname}-block h3 {
    margin: 0 0 0.75rem;
}

@media (max-width: 900px) {
    .{dirname}-content,
    .{dirname}-content.has-left-sidebar,
    .{dirname}-content.has-right-sidebar,
    .{dirname}-content.has-left-sidebar.has-right-sidebar {
        grid-template-columns: 1fr;
    }
}

.{dirname}-footer {
    text-align: center;
    padding: 2rem 1rem;
    border-top: 1px solid #e2e8f0;
}
CSS;
    }

    private function darkCss(): string
    {
        return <<<'CSS'
/* {Dirname} Theme — Dark mode overrides */

[data-theme="dark"],
.{dirname}-dark {
    --{dirname}-bg: #0f172a;
    --{dirname}-text: #e2e8f0;
    --{dirname}-primary: #3b82f6;
}
CSS;
    }

    private function themeJs(): string
    {
        return <<<'JS'
/**
 * {Dirname} Theme — JavaScript
 *
 * Dark mode toggle, sticky header, back-to-top button.
 */
document.addEventListener('DOMContentLoaded', function () {
    // Dark mode toggle
    const toggle = document.getElementById('{dirname}-dark-toggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            const html = document.documentElement;
            const current = html.getAttribute('data-theme');
            html.setAttribute('data-theme', current === 'dark' ? 'light' : 'dark');
        });
    }

    // Back-to-top button
    const backToTop = document.getElementById('{dirname}-back-to-top');
    if (backToTop) {
        window.addEventListener('scroll', function () {
            backToTop.style.display = window.scrollY > 300 ? 'block' : 'none';
        });
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
});
JS;
    }

    private function preferencesJs(): string
    {
        return <<<'JS'
/**
 * {Dirname} Theme — User preferences (color, font, layout).
 */
document.addEventListener('DOMContentLoaded', function () {
    // Load saved preferences from cookie/localStorage
    const prefs = JSON.parse(localStorage.getItem('{dirname}-prefs') || '{}');

    // Apply preferences
    if (prefs.darkMode) {
        document.documentElement.setAttribute('data-theme', 'dark');
    }

    // Save preferences handler
    const form = document.getElementById('{dirname}-preferences-form');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const data = new FormData(form);
            const newPrefs = Object.fromEntries(data.entries());
            localStorage.setItem('{dirname}-prefs', JSON.stringify(newPrefs));
            location.reload();
        });
    }
});
JS;
    }

    private function headerTpl(): string
    {
        return <<<'TPL'
<{* {Dirname} Theme — Navigation header *}>
<header class="{dirname}-header">
    <a href="<{$xoops_url}>/" class="{dirname}-header__logo"><{$xoops_sitename|escape}></a>
    <{include file="$xoops_theme/tpl/nav-menu.tpl"}>
    <button id="{dirname}-dark-toggle" aria-label="Toggle dark mode">&#9790;</button>
</header>
TPL;
    }

    private function navMenuTpl(): string
    {
        return <<<'TPL'
<{* {Dirname} Theme — System Menu rendering *}>
<nav class="{dirname}-nav">
    <{if isset($xoops_mainmenu)}>
        <ul class="{dirname}-nav__list">
            <{foreach item=menuItem from=$xoops_mainmenu}>
                <li><a href="<{$menuItem.link}>"><{$menuItem.title|escape}></a></li>
            <{/foreach}>
        </ul>
    <{/if}>
</nav>
TPL;
    }

    private function heroTpl(): string
    {
        return <<<'TPL'
<{* {Dirname} Theme — Hero section *}>
<{* Integrate with XMF widget system: <{widget name="xmf:hero"}> *}>
<section class="{dirname}-hero">
    <h1><{$xoops_sitename|escape}></h1>
    <p><{$xoops_slogan|escape}></p>
</section>
TPL;
    }

    private function contentTpl(): string
    {
        return <<<'TPL'
<{* {Dirname} Theme — Main content area *}>
<div class="{dirname}-content<{if $xoBlocks.canvas_left|default:null}> has-left-sidebar<{/if}><{if $xoBlocks.canvas_right|default:null}> has-right-sidebar<{/if}>">
    <{if $xoBlocks.canvas_left|default:null}>
    <aside class="{dirname}-content__sidebar {dirname}-content__sidebar--left">
        <{foreach item=block from=$xoBlocks.canvas_left}>
            <div class="{dirname}-block">
                <h3><{$block.title|escape}></h3>
                <{$block.content}>
            </div>
        <{/foreach}>
    </aside>
    <{/if}>
    <main class="{dirname}-content__main">
        <{$xoops_contents}>
    </main>
    <{if $xoBlocks.canvas_right|default:null}>
    <aside class="{dirname}-content__sidebar">
        <{foreach item=block from=$xoBlocks.canvas_right}>
            <div class="{dirname}-block">
                <h3><{$block.title|escape}></h3>
                <{$block.content}>
            </div>
        <{/foreach}>
    </aside>
    <{/if}>
</div>
TPL;
    }

    private function sidebarTpl(): string
    {
        return <<<'TPL'
<{* {Dirname} Theme — Sidebar *}>
<aside class="{dirname}-sidebar">
    <{foreach item=block from=$xoBlocks.canvas_left|default:null}>
        <div class="{dirname}-block">
            <h3><{$block.title|escape}></h3>
            <{$block.content}>
        </div>
    <{/foreach}>
</aside>
TPL;
    }

    private function footerTpl(): string
    {
        return <<<'TPL'
<{* {Dirname} Theme — Footer *}>
<footer class="{dirname}-footer">
    <p>&copy; <{$xtf_year}> <{$xoops_sitename|escape}>. <{$xoops_footer}></p>
    <button id="{dirname}-back-to-top" style="display:none;">&#8679; Top</button>
</footer>
TPL;
    }

    private function preferencesPanelTpl(): string
    {
        return <<<'TPL'
<{* {Dirname} Theme — Preferences offcanvas panel *}>
<div id="{dirname}-preferences" class="{dirname}-preferences" hidden>
    <form id="{dirname}-preferences-form">
        <h2><{$smarty.const._MI_{DIRNAME}_PREFERENCES}></h2>
        <label>
            <input type="checkbox" name="darkMode" value="1">
            <{$smarty.const._MI_{DIRNAME}_DARK_MODE}>
        </label>
        <button type="submit"><{$smarty.const._MI_{DIRNAME}_SAVE}></button>
    </form>
</div>
TPL;
    }

    private function language(): string
    {
        return <<<'PHP'
<?php

declare(strict_types=1);

// {Dirname} Theme — Language constants
define('_MI_{DIRNAME}_PREFERENCES', 'Preferences');
define('_MI_{DIRNAME}_DARK_MODE', 'Dark Mode');
define('_MI_{DIRNAME}_SAVE', 'Save');
define('_MI_{DIRNAME}_BACK_TO_TOP', 'Back to Top');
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
