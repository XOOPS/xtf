<?php

declare(strict_types=1);

namespace Xtf\Customizer;

use Xtf\Asset\DesignTokenRegistry;
use Xtf\Customizer\Admin\CustomizerForm;
use Xtf\Layout\SlotLayout;
use Xtf\Logging\ErrorLogger;
use Xtf\Preferences\PreferencesManager;
use Xtf\Theme\ThemeManifest;

/**
 * Coordinator facade for the XTF Customizer subsystem.
 *
 * Orchestrates DatabaseProvider, TokenEditor, LayoutEditor, PreviewRenderer,
 * and CustomizerForm into a single entry point for the admin panel.
 */
final class CustomizerService
{
    /**
     * @param \XoopsDatabase   $db              Database instance for DDL operations
     * @param ThemeManifest    $manifest         Theme configuration manifest
     * @param DatabaseProvider $provider         Preferences provider (DB-backed)
     * @param TokenEditor      $tokenEditor      Design token override manager
     * @param LayoutEditor     $layoutEditor     Slot visibility/ordering editor
     * @param PreviewRenderer  $previewRenderer  CSS preview generator
     */
    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly ThemeManifest $manifest,
        private readonly DatabaseProvider $provider,
        private readonly TokenEditor $tokenEditor,
        private readonly LayoutEditor $layoutEditor,
        private readonly PreviewRenderer $previewRenderer,
    ) {
    }

    /**
     * Factory: builds all dependencies from a database connection, manifest, and optional user ID.
     */
    public static function create(\XoopsDatabase $db, ThemeManifest $manifest, int $uid = 0): self
    {
        $themeId = $manifest->id();
        $provider = new DatabaseProvider($db, $themeId, $uid);
        $tokenEditor = new TokenEditor($db, $themeId);
        $layout = SlotLayout::fromManifest($manifest);
        $layoutEditor = new LayoutEditor($provider, $layout);
        $previewRenderer = new PreviewRenderer();

        return new self($db, $manifest, $provider, $tokenEditor, $layoutEditor, $previewRenderer);
    }

    /**
     * Ensure the Customizer database tables exist.
     *
     * Executes CREATE TABLE IF NOT EXISTS for both xtf_preferences and xtf_design_tokens.
     */
    public function ensureTables(): void
    {
        $prefix = $this->db->prefix() . '_';

        $this->db->exec(Schema::preferencesTableSql($prefix));
        $this->db->exec(Schema::designTokensTableSql($prefix));
    }

    /**
     * Return a PreferencesManager wired to the database provider and theme manifest.
     */
    public function preferencesManager(): PreferencesManager
    {
        return new PreferencesManager($this->provider, $this->manifest);
    }

    /**
     * Build a DesignTokenRegistry from the manifest with database overrides applied.
     */
    public function tokenRegistry(): DesignTokenRegistry
    {
        $registry = DesignTokenRegistry::fromManifest($this->manifest);
        $this->tokenEditor->applyToRegistry($registry);

        return $registry;
    }

    /**
     * Return a CustomizerForm wired to the manifest and current preferences.
     */
    public function form(): CustomizerForm
    {
        return new CustomizerForm($this->manifest, $this->preferencesManager());
    }

    /**
     * Return the layout editor instance.
     */
    public function layoutEditor(): LayoutEditor
    {
        return $this->layoutEditor;
    }

    /**
     * Save a single preference value.
     */
    public function savePreference(string $key, mixed $value): void
    {
        $this->provider->set($key, $value);
    }

    /**
     * Save a single design token override.
     */
    public function saveToken(string $key, string $value): void
    {
        $this->tokenEditor->saveOverride($key, $value);
    }

    /**
     * Delete all preferences for the current theme/user scope.
     */
    public function resetPreferences(): void
    {
        $table = $this->db->prefix('xtf_preferences');
        $themeId = $this->db->quote($this->manifest->id());

        $sql = sprintf('DELETE FROM %s WHERE theme_id = %s', $table, $themeId);

        try {
            $this->db->exec($sql);
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'CustomizerService::resetPreferences');
        }
    }

    /**
     * Delete all design token overrides for the current theme.
     */
    public function resetTokens(): void
    {
        $this->tokenEditor->resetAll();
    }

    /**
     * Generate preview CSS combining token overrides and preference overrides.
     *
     * Builds a temporary DesignTokenRegistry with additional token overrides applied,
     * merges current preferences with preference overrides, and renders CSS.
     *
     * @param array<string, string> $tokenOverrides Temporary token overrides for preview
     * @param array<string, mixed>  $prefOverrides  Temporary preference overrides for preview
     */
    public function previewCss(array $tokenOverrides = [], array $prefOverrides = []): string
    {
        // Build registry with both DB overrides and preview overrides
        $registry = $this->tokenRegistry();

        foreach ($tokenOverrides as $key => $value) {
            $registry->override($key, $value);
        }

        // Merge current preferences with preview overrides
        $currentPrefs = $this->preferencesManager()->toArray();
        $mergedPrefs = array_merge($currentPrefs, $prefOverrides);

        return $this->previewRenderer->render($registry, $mergedPrefs);
    }
}
