<?php

declare(strict_types=1);

namespace Xtf\Marketplace;

/**
 * Typed representation of an exported theme manifest.
 *
 * Required fields: schemaVersion, themeId, name, version, exportedAt, placements.
 * Optional fields: preferences (only overrides, not defaults), tokenOverrides (only non-default).
 *
 * The themeId is the stable dirname-based identity (e.g., "starter-admin").
 * The name is the human-readable display name (e.g., "XTF Starter Admin").
 * Import should key on themeId, not name.
 */
final readonly class ExportManifest
{
    /**
     * @param array<string, list<array<string, mixed>>> $placements slot => widgets
     * @param array<string, mixed>                      $preferences
     * @param array<string, string>                     $tokenOverrides
     */
    public function __construct(
        public int $schemaVersion,
        public string $themeId,
        public string $name,
        public string $version,
        public string $exportedAt,
        public array $placements,
        public array $preferences,
        public array $tokenOverrides,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'schema_version'  => $this->schemaVersion,
            'theme_id'        => $this->themeId,
            'name'            => $this->name,
            'version'         => $this->version,
            'exported_at'     => $this->exportedAt,
            'placements'      => $this->placements,
            'preferences'     => $this->preferences,
            'token_overrides' => $this->tokenOverrides,
        ];
    }
}
