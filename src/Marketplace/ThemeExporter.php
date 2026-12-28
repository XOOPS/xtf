<?php

declare(strict_types=1);

namespace Xtf\Marketplace;

use Xtf\Customizer\CustomizerService;
use Xtf\Theme\ThemeManifest;

/**
 * Bundles theme config, slot placements, and customizer settings into portable JSON.
 *
 * Exports a complete theme snapshot that can be shared via marketplace
 * or imported into another XOOPS installation via ThemeImporter.
 */
final class ThemeExporter
{
    public function __construct(
        private readonly ThemeManifest $manifest,
        private readonly SlotPlacementManager $placements,
        private readonly ?CustomizerService $customizer = null,
    ) {
    }

    /**
     * Build the export manifest array.
     *
     * @return array<string, mixed>
     */
    /**
     * @return array<string, mixed>
     */
    public function exportManifest(): array
    {
        return $this->export()->toArray();
    }

    /**
     * Build a typed export manifest.
     */
    public function export(): ExportManifest
    {
        return new ExportManifest(
            schemaVersion: 1,
            themeId: $this->manifest->id(),
            name: $this->manifest->name(),
            version: $this->manifest->version(),
            exportedAt: (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
            placements: $this->placements->getAllPlacements(),
            preferences: $this->resolvePreferences(),
            tokenOverrides: $this->resolveTokenOverrides(),
        );
    }

    /**
     * Serialize the export manifest as pretty-printed JSON.
     */
    public function toJson(): string
    {
        $encoded = json_encode($this->exportManifest(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        return $encoded;
    }

    /**
     * Create a ZIP archive containing manifest.json and theme.json.
     *
     * @param string $outputPath Absolute path for the output ZIP file
     *
     * @return string The output path on success
     *
     * @throws \RuntimeException If ext-zip is unavailable or ZIP creation fails
     */
    public function toZip(string $outputPath): string
    {
        if (!extension_loaded('zip')) {
            throw new \RuntimeException(
                'ext-zip is required for ZIP export. Install the PHP zip extension.'
            );
        }

        $zip = new \ZipArchive();
        $result = $zip->open($outputPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        if ($result !== true) {
            throw new \RuntimeException(
                sprintf('Failed to create ZIP archive at %s (error code: %d)', $outputPath, $result)
            );
        }

        // Add the export manifest
        $zip->addFromString('manifest.json', $this->toJson());

        // Add the raw theme.json from the manifest
        $zip->addFromString(
            'theme.json',
            json_encode($this->manifest->raw(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
        );

        $zip->close();

        return $outputPath;
    }

    /**
     * Resolve preference overrides by comparing saved values against manifest defaults.
     *
     * Only non-default values are exported, preventing resolved defaults from being
     * persisted as explicit overrides on import.
     *
     * @return array<string, mixed>
     */
    private function resolvePreferences(): array
    {
        if ($this->customizer === null) {
            return [];
        }

        $allPrefs = $this->customizer->preferencesManager()->toArray();
        $manifestPrefs = $this->manifest->preferences();

        $overrides = [];

        foreach ($allPrefs as $key => $value) {
            // Only export if the value differs from the manifest default
            $manifestDefault = $manifestPrefs[$key]['default'] ?? null;

            // Normalize both sides to string for comparison:
            // DB stores strings, manifest defaults may be bool/int/string
            $valueStr = is_scalar($value) ? (string) $value : '';
            $defaultStr = is_scalar($manifestDefault) ? (string) $manifestDefault : '';

            if ($valueStr !== $defaultStr) {
                $overrides[$key] = $value;
            }
        }

        return $overrides;
    }

    /**
     * Resolve token overrides by comparing the registry (defaults + overrides)
     * against the manifest defaults. Only non-default values are exported.
     *
     * @return array<string, string>
     */
    private function resolveTokenOverrides(): array
    {
        if ($this->customizer === null) {
            return [];
        }

        $registry = $this->customizer->tokenRegistry();
        $allTokens = $registry->all();
        $manifestDefaults = $this->manifest->tokens();

        $overrides = [];

        foreach ($allTokens as $key => $value) {
            // Only include tokens that differ from the manifest defaults
            if (!isset($manifestDefaults[$key]) || $manifestDefaults[$key] !== $value) {
                $overrides[$key] = $value;
            }
        }

        return $overrides;
    }
}
