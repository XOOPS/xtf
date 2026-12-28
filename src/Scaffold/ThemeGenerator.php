<?php

declare(strict_types=1);

namespace Xtf\Scaffold;

/**
 * Generates a complete working theme directory from templates.
 *
 * Creates a new theme directory populated with all necessary files for either
 * an admin or frontend XOOPS theme, with dirname placeholders replaced.
 */
final class ThemeGenerator
{
    /**
     * Generate a theme scaffold.
     *
     * @param string $name      Theme dirname (lowercase, e.g., 'mytheme')
     * @param string $type      Theme type: 'admin' or 'frontend'
     * @param string $outputDir Parent directory where the theme directory will be created
     *
     * @throws \InvalidArgumentException If $type is not 'admin' or 'frontend'
     * @throws \RuntimeException         If the target directory already exists
     */
    public function generate(string $name, string $type, string $outputDir): void
    {
        if ($type !== 'admin' && $type !== 'frontend') {
            throw new \InvalidArgumentException(
                sprintf('Invalid theme type "%s". Must be "admin" or "frontend".', $type),
            );
        }

        $themeDir = rtrim($outputDir, '/\\') . '/' . $name;

        if (is_dir($themeDir)) {
            throw new \RuntimeException(
                sprintf('Theme directory already exists: %s', $themeDir),
            );
        }

        $template = match ($type) {
            'admin'    => new AdminThemeTemplate(),
            'frontend' => new FrontendThemeTemplate(),
        };

        $files = $template->files();

        foreach ($files as $relativePath => $content) {
            $resolvedPath = $this->replacePlaceholders($relativePath, $name);
            $resolvedContent = $this->replacePlaceholders($content, $name);

            $fullPath = $themeDir . '/' . $resolvedPath;
            $dir = dirname($fullPath);

            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            file_put_contents($fullPath, $resolvedContent);
        }
    }

    /**
     * Replace dirname placeholders in a string.
     *
     * Replacements:
     *   {dirname}  -> mytheme   (lowercase)
     *   {DIRNAME}  -> MYTHEME   (uppercase)
     *   {Dirname}  -> Mytheme   (ucfirst)
     */
    private function replacePlaceholders(string $text, string $name): string
    {
        return str_replace(
            ['{dirname}', '{DIRNAME}', '{Dirname}'],
            [strtolower($name), strtoupper($name), ucfirst(strtolower($name))],
            $text,
        );
    }
}
