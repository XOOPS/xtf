<?php

declare(strict_types=1);

namespace Xtf\Marketplace;

use Xtf\Customizer\CustomizerService;

/**
 * Imports theme configuration from a JSON manifest and merges into the database.
 *
 * Parses exported JSON (produced by ThemeExporter), validates the structure
 * and placement compatibility (slot names, widget names), then imports placements
 * into SlotPlacementManager. When a CustomizerService is available, also imports
 * preferences and design token overrides.
 *
 * Replace mode performs full validation before clearing any existing placements,
 * preventing partial data loss on validation failure.
 */
final class ThemeImporter
{
    /** @var list<string> Known slot names for compatibility validation */
    private array $knownSlots = [];

    /** @var list<string> Known widget names for compatibility validation */
    private array $knownWidgets = [];

    public function __construct(
        private readonly SlotPlacementManager $placements,
        private readonly ?CustomizerService $customizer = null,
    ) {
    }

    /**
     * Set known slot names for import validation.
     *
     * When set, placement slot names are validated against this list.
     * Unknown slots are rejected before any data mutation occurs.
     *
     * @param list<string> $slots
     */
    public function setKnownSlots(array $slots): void
    {
        $this->knownSlots = $slots;
    }

    /**
     * Set known widget names for import validation.
     *
     * When set, placement widget names are validated against this list.
     * Unknown widgets are rejected before any data mutation occurs.
     *
     * @param list<string> $widgets
     */
    public function setKnownWidgets(array $widgets): void
    {
        $this->knownWidgets = $widgets;
    }

    /**
     * Import theme configuration from a JSON string.
     *
     * Parses the JSON, validates the manifest structure and compatibility,
     * then imports placements (plus preferences/tokens if CustomizerService is available).
     *
     * In replace mode, all validation passes before any slots are cleared.
     *
     * @param bool $replace If true, clear existing placements per slot before importing
     *
     * @return array{success: bool, message: string, placements_imported: int, preferences_imported: int, tokens_imported: int}
     */
    public function importFromJson(string $json, bool $replace = false): array
    {
        $emptyResult = [
            'success' => false,
            'message' => '',
            'placements_imported' => 0,
            'preferences_imported' => 0,
            'tokens_imported' => 0,
        ];

        // Parse JSON
        try {
            $manifest = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            $emptyResult['message'] = 'Invalid JSON: ' . $e->getMessage();
            return $emptyResult;
        }

        if (!is_array($manifest)) {
            $emptyResult['message'] = 'Invalid JSON: decoded value is not an array';
            return $emptyResult;
        }

        // Schema validation
        /** @var array<string, mixed> $manifest */
        $errors = $this->validate($manifest);

        if ($errors !== []) {
            $emptyResult['message'] = 'Validation failed: ' . implode('; ', $errors);
            return $emptyResult;
        }

        // Compatibility validation (slots + widgets) — before any mutation
        /** @var array<string, list<array{widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int}>> $placementsData */
        $placementsData = $manifest['placements'];
        $compatErrors = $this->validateCompatibility($placementsData);

        if ($compatErrors !== []) {
            $emptyResult['message'] = 'Compatibility check failed: ' . implode('; ', $compatErrors);
            return $emptyResult;
        }

        // All validation passed — safe to mutate
        $placementsImported = $this->importPlacements($placementsData, $replace);

        // Import preferences (if customizer available)
        $preferencesImported = 0;
        if ($this->customizer !== null && isset($manifest['preferences']) && is_array($manifest['preferences'])) {
            /** @var array<string, mixed> $preferences */
            $preferences = $manifest['preferences'];
            $preferencesImported = $this->importPreferences($preferences);
        }

        // Import token overrides (if customizer available)
        $tokensImported = 0;
        if ($this->customizer !== null && isset($manifest['token_overrides']) && is_array($manifest['token_overrides'])) {
            /** @var array<string, string> $tokenOverrides */
            $tokenOverrides = $manifest['token_overrides'];
            $tokensImported = $this->importTokenOverrides($tokenOverrides);
        }

        $result = new ImportResult(
            success: true,
            message: 'Import completed successfully',
            placementsImported: $placementsImported,
            preferencesImported: $preferencesImported,
            tokensImported: $tokensImported,
        );

        return $result->toArray();
    }

    /**
     * Validate a manifest array for required fields and types.
     *
     * Required: 'name' or 'theme_id', 'placements' (array).
     * Optional: 'preferences' (array), 'token_overrides' (array).
     *
     * @param array<string, mixed> $manifest
     *
     * @return list<string> Validation errors (empty if valid)
     */
    public function validate(array $manifest): array
    {
        $errors = [];

        // Schema version check
        if (isset($manifest['schema_version']) && $manifest['schema_version'] !== 1) {
            $version = is_scalar($manifest['schema_version']) ? (string) $manifest['schema_version'] : 'unknown';
            $errors[] = sprintf("Unsupported schema version: %s (expected: 1)", $version);
        }

        // Required fields
        if (!isset($manifest['name']) && !isset($manifest['theme_id'])) {
            $errors[] = "Missing required field: 'name' or 'theme_id'";
        }

        if (!isset($manifest['placements'])) {
            $errors[] = "Missing required field: 'placements'";
        } elseif (!is_array($manifest['placements'])) {
            $errors[] = "Field 'placements' must be an array";
        }

        // Optional fields — validate type if present
        if (isset($manifest['preferences']) && !is_array($manifest['preferences'])) {
            $errors[] = "Field 'preferences' must be an array";
        }

        if (isset($manifest['token_overrides']) && !is_array($manifest['token_overrides'])) {
            $errors[] = "Field 'token_overrides' must be an array";
        }

        return $errors;
    }

    /**
     * Validate placement data against known slots and widgets.
     *
     * Only checks if known slots/widgets have been set via setKnownSlots()/setKnownWidgets().
     * This runs BEFORE any mutation — if it fails, no data changes occur.
     *
     * @param array<string, list<array{widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int}>> $placementsData
     *
     * @return list<string> Compatibility errors (empty if valid)
     */
    public function validateCompatibility(array $placementsData): array
    {
        $errors = [];

        foreach ($placementsData as $slotName => $widgets) {
            // Validate slot name
            if ($this->knownSlots !== [] && !in_array($slotName, $this->knownSlots, true)) {
                $errors[] = sprintf("Unknown slot: '%s'", $slotName);
                continue; // Skip widget checks for unknown slot
            }

            // Validate widget names
            if ($this->knownWidgets !== []) {
                foreach ($widgets as $widget) {
                    $widgetName = $widget['widget_name'] ?? '';
                    if (is_string($widgetName) && $widgetName !== '' && !in_array($widgetName, $this->knownWidgets, true)) {
                        $errors[] = sprintf("Unknown widget '%s' in slot '%s'", $widgetName, $slotName);
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Import placements from the manifest into the SlotPlacementManager.
     *
     * @param array<string, list<array{widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int}>> $placementsData
     */
    private function importPlacements(array $placementsData, bool $replace): int
    {
        $count = 0;

        foreach ($placementsData as $slotName => $widgets) {
            if ($replace) {
                $this->placements->clearSlot($slotName);
            }

            foreach ($widgets as $widget) {
                $widgetName = $widget['widget_name'] ?? '';
                if (!is_string($widgetName) || $widgetName === '') {
                    continue;
                }

                /** @var array<string, mixed> $props */
                $props = is_array($widget['widget_props'] ?? null) ? $widget['widget_props'] : [];
                $variant = isset($widget['widget_variant']) && is_string($widget['widget_variant'])
                    ? $widget['widget_variant']
                    : null;
                $sortOrder = isset($widget['sort_order']) && is_int($widget['sort_order'])
                    ? $widget['sort_order']
                    : 0;

                $this->placements->placeWidget($slotName, $widgetName, $props, $variant, $sortOrder);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Import preferences via the CustomizerService.
     *
     * @param array<string, mixed> $preferences
     */
    private function importPreferences(array $preferences): int
    {
        if ($this->customizer === null) {
            return 0;
        }

        $count = 0;

        foreach ($preferences as $key => $value) {
            $this->customizer->savePreference($key, $value);
            $count++;
        }

        return $count;
    }

    /**
     * Import design token overrides via the CustomizerService.
     *
     * @param array<string, string> $tokenOverrides
     */
    private function importTokenOverrides(array $tokenOverrides): int
    {
        if ($this->customizer === null) {
            return 0;
        }

        $count = 0;

        foreach ($tokenOverrides as $key => $value) {
            if (is_string($value)) {
                $this->customizer->saveToken($key, $value);
                $count++;
            }
        }

        return $count;
    }
}
