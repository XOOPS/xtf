<?php

declare(strict_types=1);

namespace Xtf\Theme;

/**
 * Walks theme inheritance chains defined by "extends" in theme.json manifests.
 *
 * Given a child theme path and a search root directory, ThemeResolver loads
 * the manifest chain (child -> parent -> grandparent -> ...) and provides
 * merge methods for assets, options, and slot templates.
 */
final class ThemeResolver
{
    /**
     * Resolve the full inheritance chain for a theme.
     *
     * Returns an ordered array of ThemeManifest objects: [child, parent, grandparent, ...].
     * The child theme is always first, the root ancestor is last.
     *
     * @param string $themePath  Absolute path to the starting (child) theme directory
     * @param string $searchRoot Absolute path to the directory containing all theme directories
     *
     * @return list<ThemeManifest>
     *
     * @throws \RuntimeException If a parent theme is not found or a circular reference is detected
     */
    public function resolveChain(string $themePath, string $searchRoot): array
    {
        $chain = [];
        $visited = [];
        $currentPath = rtrim($themePath, '/\\');
        $searchRoot = rtrim($searchRoot, '/\\');

        while (true) {
            $manifest = ThemeManifest::load($currentPath);
            $dirName = basename($currentPath);

            if (isset($visited[$dirName])) {
                throw new \RuntimeException(
                    sprintf(
                        'Circular theme inheritance detected: "%s" appears twice in the chain [%s]',
                        $dirName,
                        implode(' -> ', array_keys($visited)) . ' -> ' . $dirName,
                    ),
                );
            }

            $visited[$dirName] = true;
            $chain[] = $manifest;

            $parent = $manifest->extends_();

            if ($parent === '') {
                break;
            }

            $parentPath = $searchRoot . '/' . $parent;

            if (!is_dir($parentPath)) {
                throw new \RuntimeException(
                    sprintf(
                        'Parent theme "%s" not found in search root "%s"',
                        $parent,
                        $searchRoot,
                    ),
                );
            }

            $currentPath = $parentPath;
        }

        return $chain;
    }

    /**
     * Merge CSS and JS assets from the inheritance chain.
     *
     * Parent assets come first, child assets append. Duplicates are removed
     * (keeping the first occurrence, which is the parent's).
     *
     * @param list<ThemeManifest> $chain Ordered [child, parent, ...] as returned by resolveChain()
     *
     * @return array{css: list<string>, js: list<string>}
     */
    public function mergeAssets(array $chain): array
    {
        if ($chain === []) {
            return ['css' => [], 'js' => []];
        }

        // Reverse so parent assets come first (chain is child-first)
        $reversed = array_reverse($chain);

        $css = [];
        $js = [];

        foreach ($reversed as $manifest) {
            foreach ($manifest->css() as $file) {
                if (!in_array($file, $css, true)) {
                    $css[] = $file;
                }
            }

            foreach ($manifest->js() as $file) {
                if (!in_array($file, $js, true)) {
                    $js[] = $file;
                }
            }
        }

        return ['css' => $css, 'js' => $js];
    }

    /**
     * Merge options from the inheritance chain.
     *
     * Child options override parent options via array_replace_recursive.
     *
     * @param list<ThemeManifest> $chain Ordered [child, parent, ...] as returned by resolveChain()
     *
     * @return array<string, mixed>
     */
    public function mergeOptions(array $chain): array
    {
        if ($chain === []) {
            return [];
        }

        // Reverse so parent is base, child overrides
        $reversed = array_reverse($chain);

        /** @var array<string, mixed> $merged */
        $merged = [];

        foreach ($reversed as $manifest) {
            /** @var array<string, mixed> $merged */
            $merged = array_replace_recursive($merged, $manifest->options());
        }

        return $merged;
    }

    /**
     * Merge slot template mappings from the inheritance chain.
     *
     * Child slot templates override specific slots while inheriting the rest
     * from the parent.
     *
     * @param list<ThemeManifest> $chain Ordered [child, parent, ...] as returned by resolveChain()
     *
     * @return array<string, string>
     */
    public function mergeSlotTemplates(array $chain): array
    {
        if ($chain === []) {
            return [];
        }

        // Reverse so parent is base, child overrides
        $reversed = array_reverse($chain);
        $merged = [];

        foreach ($reversed as $manifest) {
            foreach ($manifest->slotTemplates() as $slot => $template) {
                $merged[$slot] = $template;
            }
        }

        return $merged;
    }
}
